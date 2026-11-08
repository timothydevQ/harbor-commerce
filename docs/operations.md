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
