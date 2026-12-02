# Operations runbook

## Hosting: GoDaddy + Cloudflare

**Domain at GoDaddy, DNS and edge at Cloudflare, origin on GoDaddy hosting.**

1. **Cloudflare:** add the site (Free plan works; Pro adds WAF managed rules and a longer rate-limit window).
2. `cd infra/cloudflare && cp terraform.tfvars.example terraform.tfvars`, fill in `domain` and `origin_ip`, then `export TF_VAR_cloudflare_api_token=…`
3. `terraform apply`, then copy the `nameservers` output.
4. **GoDaddy:** Domain Portfolio → domain → DNS → Nameservers → *Change* → *I'll use my own nameservers* → paste both Cloudflare nameservers. Turn off GoDaddy DNSSEC first, then re-enable it in Cloudflare once the zone is active.
5. **GoDaddy hosting:** make sure an SSL certificate is on the origin (cPanel AutoSSL, or install a Cloudflare Origin CA certificate). This is what makes `ssl = "strict"` work.
6. Add the `infra/godaddy/htaccess.production` rules and the `wp-config-production.php` additions on the server.
7. In cPanel → Cron Jobs: `*/5 * * * * cd ~/public_html && wp cron event run --due-now >/dev/null 2>&1`
8. Once traffic is proxied, uncomment the origin lockdown block in `.htaccess`.
9. Put `terraform output zone_id` and a **Cache Purge-only** API token into `HARBOR_CF_ZONE_ID` and `HARBOR_CF_API_TOKEN`.

> **GoDaddy Managed WordPress** has no `.htaccess` access and handles its own caching. Skip steps 6 and 8, keep the Cloudflare cache rules, and deploy over SFTP/SSH with `deploy.sh` (excludes protect `gd-system-plugin`).

## Deploys

```bash
./infra/godaddy/deploy.sh staging --dry-run   # show what would change
./infra/godaddy/deploy.sh staging
./infra/godaddy/deploy.sh production          # asks you to type "ship it"
```

Each deploy does the following: builds, takes a DB and code backup, turns on maintenance mode, rsyncs the code (never uploads or wp-config), runs `update-db` and `wc update`, flushes Elementor CSS, rewrites and object cache, purges Cloudflare, runs the smoke test and `wp harbor audit`. **If any step fails, it rolls back automatically.** Merges to `main` deploy to staging via GitHub Actions. Production goes through `workflow_dispatch` behind a GitHub environment approval.

Backups: `./infra/godaddy/backup.sh production` (DB + uploads, dump verified). Run it nightly and keep GoDaddy's backups as a second copy.

## Plugin management

- Every third-party plugin is declared in `composer.json` (WPackagist) and pinned in `composer.lock`.
- Production has `DISALLOW_FILE_MODS`, so nobody installs or updates plugins from wp-admin.
- **Update cadence:** run `make audit` weekly. Apply security releases within 48 h. Batch minor releases weekly. Hold major WooCommerce/Elementor releases for 1–2 weeks (until the .1 release), test them on staging, and check WooCommerce → Status → Templates.
- **Minimal plugin set.** Each plugin adds attack surface and slows the site, so prefer a few lines in `harbor-store-core` over a plugin for a single feature. `wp harbor audit` flags inactive plugins.

| Plugin | Why |
|---|---|
| WooCommerce | Commerce engine (HPOS on) |
| Elementor | Page building for marketing pages |
| WooCommerce Stripe Gateway / PayPal Payments | Real payment rails |
| Redis Object Cache | Persistent object cache |
| Wordfence | Malware scanning and file-change alerts (firewall duplicated by Cloudflare, so keep it in learning/basic mode) |
| UpdraftPlus | Off-site backups (S3/B2) |
| WP Mail SMTP | Order emails sent via authenticated SMTP or API (matches the SPF/DMARC records in Terraform) |

## Security layers

| Layer | Controls |
|---|---|
| Edge (Cloudflare) | TLS 1.2+, HSTS, WAF custom rules (xmlrpc, sensitive files, uploads PHP, user enumeration), country challenge on admin, rate limits on login and checkout (card testing) |
| Origin | Only Cloudflare IPs allowed, directory listing off, sensitive files denied, PHP blocked in uploads |
| WordPress | `DISALLOW_FILE_EDIT/MODS`, app passwords for admins only, login throttling, generic login errors, REST users endpoint hidden, author scans redirected, generator tags removed |
| Application | Nonces and capability checks on every admin action, all output escaped, inputs sanitised, signed and idempotent webhooks, secrets in wp-config, never in options |
| Headers | CSP (report-only → enforce), X-Content-Type-Options, X-Frame-Options, Referrer-Policy, Permissions-Policy, COOP, `no-store` on cart/checkout/account |
| People | 2FA for every admin (Wordfence), least-privilege roles (Shop Manager for staff), no `admin` username |

**Incident checklist:** turn on maintenance mode → switch Cloudflare to "Under Attack" → rotate wp-config salts and all API keys → `wp core verify-checksums && wp plugin verify-checksums --all` → restore from the last clean backup → review Wordfence and access logs.

## Performance budgets

| Metric | Budget | Enforced by |
|---|---|---|
| LCP (mobile, p75) | < 2.5 s | Image preload + `fetchpriority`, edge HTML cache |
| INP (p75) | < 200 ms | No jQuery in theme JS, IntersectionObserver instead of scroll listeners, deferred scripts |
| CLS | < 0.1 | Fixed aspect-ratio product images, `font-display: swap` with a preloaded font |
| TTFB (cached) | < 200 ms | Cloudflare edge; nginx FastCGI cache locally |
| TTFB (uncached checkout) | < 800 ms | Redis, OPcache, HPOS, lean autoloaded options |
| Theme JS / CSS | ≤ 15 KB / ≤ 40 KB (minified) | CI bundle budget |

Quick wins already applied: no cart-fragments AJAX on non-shop pages, no WooCommerce CSS/JS on non-shop pages, no emoji script, a 60 s heartbeat, Action Scheduler retention cut to 7 days, Elementor external CSS with optimized markup and SVG icons, and no Google Fonts.

## Launch checklist

- [ ] `wp harbor audit` passes on production
- [ ] Test order with a real card, then refund it
- [ ] Webhook endpoint receiving events (check order notes)
- [ ] Tax settings reviewed (WooCommerce Tax or a tax service)
- [ ] Shipping zones checked for MI, another US state and Canada
- [ ] Transactional email passes SPF/DKIM/DMARC (mail-tester.com)
- [ ] `blog_public` = 1 (provisioning sets 0 for staging)
- [ ] GA4 purchase event received with the correct value
- [ ] Cloudflare: `cf-cache-status: HIT` on a product page for an anonymous visitor, `DYNAMIC`/`BYPASS` on checkout
- [ ] CSP report-only reviewed for a week, then switched to enforce
- [ ] Privacy policy, terms, and refund policy pages published and linked in the checkout
