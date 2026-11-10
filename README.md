# Harbor Commerce

A WooCommerce + Elementor store for **Harbor & Pine**, a fictional outdoor-gear brand. It's built as a portfolio project and touches every layer of a real e-commerce site:

| Skill area | Where it lives |
|---|---|
| **Front-end development** | Child theme with design tokens, esbuild pipeline, content-hashed assets, sticky add-to-cart, quantity steppers, accessible checkout JS ([`wp-content/themes/harbor-elementor`](wp-content/themes/harbor-elementor)) |
| **Back-end development** | `harbor-store-core` plugin: PSR-4, typed PHP 8.1, HPOS-compatible, WP-CLI commands, Site Health checks, settings screen, 55 unit tests ([`wp-content/plugins/harbor-store-core`](wp-content/plugins/harbor-store-core)) |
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

### Trying the store locally

- **Search:** the header search suggests products as you type; Enter opens the full results page.
- **Checkout:** Harbor Pay runs against a built-in sandbox in test mode (no keys, no network, no real charges).
  Card `4242 4242 4242 4242` pays; `4000 0000 0000 0002` is declined (also `…9995` insufficient funds,
  `…0069` expired, `…0127` wrong CVC).
- **Accounts:** register from *My Account* (customers choose their own password), or tick "Create an account" at checkout.
- **Email:** order confirmations, password resets, contact-form messages and newsletter notifications all land
  in Mailpit at http://localhost:8025.
- **Speed on Windows/macOS:** uncached pages take a few seconds locally because Docker reads WordPress's plugin files
  through a slow host file share. Repeat views by logged-out visitors come from the nginx page cache; production on
  Linux has no such overhead.

```bash
make test          # PHPUnit unit tests
make phpcs         # WordPress Coding Standards
make audit         # wp harbor audit — security/perf/plugin hygiene
make wp ARGS="harbor quote --zone=domestic --weight=3.1 --dims=24x13x10"
bash tests/smoke/storefront.sh http://localhost:8080
```

## Project layout

```
docker-compose.yml          nginx → php-fpm (WordPress) → MariaDB, Redis, Mailpit, WP-CLI
docker/                     nginx FastCGI-cache config, PHP/OPcache tuning
composer.json               WPackagist plugins and themes (WooCommerce, Elementor, Stripe, PayPal, Redis…) + dev tooling
scripts/                    idempotent WP-CLI provisioning, shipping zones, sample catalog
scripts/catalog/            demo data: 25 products, 6 categories, pages, menus, Pexels photos (see images/CREDITS.md)
wp-content/
  plugins/harbor-store-core/
    src/Checkout/           FieldOptimizer (pure), CheckoutOptimizer, OrderBump
    src/Payments/           HarborPayGateway, PaymentApiClient, WebhookController, WebhookSignature, GatewayRules, Money
    src/Shipping/           RateCalculator (pure), CarrierRateMethod, CarrierClient, ShippingRules, Tracking
    src/Conversion/         FreeShippingProgress (pure), FreeShippingBar, ProductSignals, FunnelTracker
    src/Security/           Hardening, LoginThrottle, SecurityHeaders
    src/Performance/        Optimizer
    src/Integrations/       CloudflareCache (async purge via Action Scheduler)
    src/Admin, src/Cli      settings page, Site Health tests, `wp harbor …`
  themes/harbor-elementor/  Hello Elementor child: tokens, Woo hooks, Elementor widgets, esbuild
infra/cloudflare/           Terraform: DNS, zone settings, cache rules, WAF, rate limits
infra/godaddy/              deploy.sh, backup.sh, .htaccess, wp-config additions
tests/Unit                  PHPUnit tests for the pure domain classes
tests/smoke                 end-to-end storefront checks (pages, headers, cart, checkout)
.github/workflows           CI (lint, phpcs, phpunit, bundle budget, terraform validate, e2e) + deploy
docs/                       architecture, UX/conversion playbook, payments/shipping, operations runbook
```

## Docs

- [Architecture](docs/architecture.md): how the pieces fit together, and the design decisions behind them
- [UX & conversion](docs/ux-conversion.md): the customer journey map and what each feature is for
- [Payments & shipping](docs/payments-shipping.md): gateway lifecycle, webhooks, rate engine, carriers
- [Operations](docs/operations.md): GoDaddy, Cloudflare, security, performance, plugin management, launch checklist
- [Elementor](docs/elementor.md): global styles, widgets, templates

## Notes

- **Harbor Pay is a sandbox processor.** It's modelled on the PaymentIntents style of API so the whole gateway lifecycle can be shown. For real money, enable the Stripe and PayPal plugins (already wired into provisioning and gateway ordering) or point `api_base` at a processor with the same shape.
- **Plugin versions:** `composer.json` uses `*` for WPackagist packages, and `composer.lock` pins the exact versions on first install. Updates are deliberate (`composer update wpackagist-plugin/woocommerce`), tested in CI, then deployed. Updates are never clicked through in production wp-admin (`DISALLOW_FILE_MODS`).
- **Font:** add `inter-var.woff2` to `wp-content/themes/harbor-elementor/assets/fonts/` (SIL OFL). Until then the system font stack is used.
