# Harbor Commerce

[![CI](https://github.com/timothydevQ/harbor-commerce/actions/workflows/ci.yml/badge.svg)](https://github.com/timothydevQ/harbor-commerce/actions/workflows/ci.yml)

A complete WooCommerce storefront for **Harbor & Pine**, a fictional outdoor-gear brand. The repository contains
everything needed to run the shop: a custom WordPress theme, a store plugin with payments, shipping and checkout
logic, a seeded product catalog, a Docker development environment, CI, and infrastructure for hosting on GoDaddy
behind Cloudflare.

![Walkthrough: browsing, live search, adding to cart and checking out with a test card](docs/images/walkthrough.gif)

## Features

**Storefront**
- Custom theme (a Hello Elementor child theme) with responsive layouts for the homepage, shop, product, cart, checkout and account pages
- Header search with live product suggestions and keyboard navigation
- AJAX add to cart, variable products (color, size), sale pricing, cross-sells and upsells
- Content pages (About, Shipping & Returns, Warranty, FAQ, Contact) with a working contact form and newsletter sign-up
- 25 seeded products across 6 categories, with photography credited in [`scripts/catalog/images/CREDITS.md`](scripts/catalog/images/CREDITS.md)

**Checkout and payments**
- Harbor Pay: a custom card gateway with tokenised card fields, idempotent charges, 3-D Secure redirects, refunds and signed webhooks
- A built-in sandbox processor for local development and CI. It needs no API keys and moves no money.
- Stripe and PayPal configuration for real payments
- Streamlined checkout: email-first ordering of fields, collapsed optional fields, free-shipping progress and an order bump

**Shipping**
- A carrier-rate shipping method using dimensional weight, with a circuit breaker and a table-rate fallback
- Shipping zones, delivery-date estimates and tracking numbers on orders

**Security and performance**
- Security headers and CSP, login throttling, user-enumeration blocking, and rate limits against card testing
- nginx FastCGI page cache, Redis object cache, and OPcache
- Cloudflare edge caching with targeted purges on product updates
- Size budgets for the theme's JavaScript and CSS, enforced in CI

<table>
  <tr>
    <td><img src="docs/images/product.jpg" alt="Product page with variation selectors"></td>
    <td><img src="docs/images/checkout.jpg" alt="Checkout with order summary and free shipping"></td>
  </tr>
</table>

## Tech stack

| Layer | Technology |
|---|---|
| Application | WordPress 7, WooCommerce, Elementor, PHP 8.3 (8.1+ supported) |
| Custom code | `harbor-store-core` plugin (PSR-4, typed PHP), `harbor-elementor` theme (esbuild) |
| Local environment | Docker Compose: nginx, PHP-FPM, MariaDB 11, Redis 7, Mailpit, WP-CLI |
| Dependencies | Composer with WPackagist for plugins and themes, npm for theme assets |
| Quality | PHPUnit, PHP_CodeSniffer (WordPress standards), GitHub Actions |
| Infrastructure | Terraform for Cloudflare (DNS, TLS, caching, WAF), SSH deploys to GoDaddy cPanel |

## Getting started

### Prerequisites

- Docker Desktop
- Node.js 20 or later
- Composer 2 (optional: it can also run through Docker, as shown below)
- `make` (optional: the equivalent commands are listed for Windows)

### Setup

```bash
git clone https://github.com/timothydevQ/harbor-commerce.git
cd harbor-commerce
cp .env.example .env    # then set ADMIN_PASSWORD
```

With `make`:

```bash
make up          # install PHP dependencies and start the containers
make assets      # build the theme's CSS and JavaScript
make provision   # install WordPress, configure WooCommerce, seed the catalog
```

Without `make` (for example on Windows):

```bash
docker run --rm -v "$PWD:/app" -w /app composer:2 install
docker compose up -d --build
(cd wp-content/themes/harbor-elementor && npm ci && npm run build)
docker compose run --rm cli bash /scripts/provision.sh
```

On Git Bash for Windows, prefix the `docker` commands with `MSYS_NO_PATHCONV=1` so container paths are not rewritten.

Provisioning is idempotent, so it is safe to run again at any time.

### Using the store

| | URL |
|---|---|
| Storefront | http://localhost:8080 |
| WordPress admin | http://localhost:8080/wp-admin (user `admin`, password from `.env`) |
| Mailpit (captured email) | http://localhost:8025 |

- **Payments:** in test mode, use card `4242 4242 4242 4242` to complete an order and `4000 0000 0000 0002` to see a
  decline. Other decline cases: `…9995` insufficient funds, `…0069` expired card, `…0127` incorrect CVC.
- **Accounts:** register from My Account, or select "Create an account" at checkout.
- **Email:** order confirmations, password resets, contact messages and newsletter notifications are delivered to Mailpit.

On Windows and macOS, the first load of each page can take a few seconds, because Docker reads WordPress's plugin files
through the host file share. Repeat visits by logged-out visitors are served from the nginx page cache. Linux hosts
do not have this overhead.

## Development

| Task | Command |
|---|---|
| Unit tests | `make test` |
| Coding standards | `make phpcs` |
| PHP syntax check | `make lint` |
| Rebuild assets on change | `make assets-watch` |
| Storefront smoke test | `bash tests/smoke/storefront.sh http://localhost:8080` |
| Security and configuration audit | `make audit` |
| Run WP-CLI | `make wp ARGS="plugin list"` |
| Quote a shipping rate | `make wp ARGS="harbor quote --zone=domestic --weight=3.1 --dims=24x13x10"` |
| Stop the containers | `make down` |

On every push and pull request, CI runs syntax checks, coding standards, the unit tests on PHP 8.1 and 8.3, the
asset build and size budget, Terraform validation, and an end-to-end smoke test against a freshly provisioned stack.

## Project structure

```
├── docker/                         nginx and PHP configuration for the local stack
├── docs/                           architecture, payments and shipping, operations, UX notes
├── infra/
│   ├── cloudflare/                 Terraform: DNS, zone settings, cache rules, WAF, rate limits
│   └── godaddy/                    deploy and backup scripts, production .htaccess and wp-config
├── scripts/
│   ├── provision.sh                installs and configures WordPress and WooCommerce
│   └── catalog/                    product data, photos, content pages and menus
├── tests/
│   ├── Unit/                       PHPUnit tests for the plugin's domain logic
│   └── smoke/                      end-to-end storefront checks
└── wp-content/
    ├── plugins/harbor-store-core/  payments, shipping, checkout, conversion, security, WP-CLI
    └── themes/harbor-elementor/    theme templates, styles, scripts and Elementor widgets
```

## Deployment

Production targets GoDaddy hosting behind Cloudflare:

- `infra/godaddy/deploy.sh` takes a backup, syncs the release over SSH, and can roll back. The `deploy-staging` and `deploy-prod` make targets call it.
- `infra/cloudflare` manages DNS, TLS, caching and firewall rules with Terraform (`make cf-plan`, `make cf-apply`).
- The GitHub Actions deploy workflow runs only when the `DEPLOY_SSH_KEY` and `DEPLOY_HOST` secrets are configured.

See [docs/operations.md](docs/operations.md) for the full runbook and launch checklist.

## Documentation

- [Architecture](docs/architecture.md): how the components fit together, and the design decisions behind them
- [Payments and shipping](docs/payments-shipping.md): the gateway lifecycle, webhooks, the rate engine and carriers
- [Operations](docs/operations.md): hosting, Cloudflare, security, performance and plugin management
- [UX and conversion](docs/ux-conversion.md): the customer journey and the purpose of each storefront feature
- [Elementor](docs/elementor.md): global styles, custom widgets and templates

## Notes

- Harbor & Pine is a fictional brand. Product photos are free stock images from Pexels, used as stand-ins.
- Harbor Pay's built-in sandbox handles charges only in test mode with no API URL configured. For real payments,
  enable Stripe or PayPal, or point Harbor Pay at a processor with the same API shape.
