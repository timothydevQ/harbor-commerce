# Harbor Commerce

A WooCommerce + Elementor store for **Harbor & Pine**, a fictional outdoor-gear brand. It's built as a portfolio project and touches every layer of a real e-commerce site:

| Skill area | Where it lives |
|---|---|
| **Front-end development** | Child theme with design tokens, esbuild pipeline, content-hashed assets, sticky add-to-cart, quantity steppers, accessible checkout JS ([`wp-content/themes/harbor-elementor`](wp-content/themes/harbor-elementor)) |
| **Back-end development** | `harbor-store-core` plugin: PSR-4, typed PHP 8.1, HPOS-compatible, WP-CLI commands, Site Health checks, settings screen, 44 unit tests ([`wp-content/plugins/harbor-store-core`](wp-content/plugins/harbor-store-core)) |
| **WordPress / WooCommerce / Elementor** | Hook-based Woo customisation (no fragile template overrides), 3 custom Elementor widgets, Elementor performance defaults, provisioning via WP-CLI |
| **GoDaddy, Cloudflare, hosting** | Terraform for DNS/TLS/cache/WAF ([`infra/cloudflare`](infra/cloudflare)), SSH deploy with backup and rollback, `.htaccess` and `wp-config` for GoDaddy cPanel ([`infra/godaddy`](infra/godaddy)) |
| **Security** | Headers + CSP, login throttling, user-enumeration blocking, signed webhooks, WAF rules, card-testing rate limits, origin lockdown |
| **Performance** | nginx FastCGI cache, Redis, OPcache/JIT, Cloudflare edge HTML caching with targeted purge, LCP preload, asset trimming, bundle budgets in CI |
| **E-commerce UX / conversion** | Free-shipping progress bar, order bump, trust strip, delivery-date estimates, honest low-stock signals, GA4 funnel events |
| **Product pages, journeys, checkout** | Reordered buy box, tabs that answer real questions, email-first checkout, collapsed optional fields, inline coupon, typo correction for email addresses |
| **Payments, shipping, plugins** | Custom **Harbor Pay** gateway (tokenised, idempotent, 3-D Secure, refunds, webhooks), Stripe/PayPal config, a **carrier-rate** shipping method using dimensional weight, a circuit breaker and table fallback, tracking numbers, Composer/WPackagist plugin management |

## Quick start

```bash
cp .env.example .env          # set ADMIN_PASSWORD
make up                       # composer install + docker compose up
make assets                   # build theme CSS/JS
make provision                # install WP, activate plugins, configure Woo, seed catalog
open http://localhost:8080    # store  ·  /wp-admin  ·  Mailpit at :8025
```

Requirements: Docker, PHP 8.1+, Composer 2, and Node 20+.

```bash
make test          # PHPUnit unit tests
make phpcs         # WordPress Coding Standards
make audit         # wp harbor audit — security/perf/plugin hygiene
make wp ARGS="harbor quote --zone=domestic --weight=3.1 --dims=24x13x10"
bash tests/smoke/storefront.sh http://localhost:8080
```

## Project layout
