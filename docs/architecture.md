# Architecture

```
Browser ──HTTPS/H3──▶ Cloudflare (WAF · rate limits · edge HTML cache · Brotli)
                           │  cache MISS / bypass (cart, checkout, account, logged-in, cart cookie)
                           ▼
                  GoDaddy origin (Apache/LiteSpeed in prod · nginx FastCGI cache locally)
                           │
                     PHP 8.3 + OPcache ── WordPress ── WooCommerce (HPOS) ── Elementor
                           │                    │
                         Redis             harbor-store-core plugin ◀── Harbor Pay webhooks
                     (object cache)             │        │
                                                │        └──▶ Carrier rate API (4s timeout, circuit breaker)
                           MariaDB ◀────────────┘
                                                └──▶ Cloudflare API (async purge via Action Scheduler)
```

## Design decisions

**Plugin for behaviour, theme for presentation.** Checkout rules, payments, shipping, security and tracking live in `harbor-store-core`, so they survive a redesign or a theme switch. The child theme only handles layout, styling and Elementor widgets.

**Pure domain core, thin WordPress adapters.** Anything with real logic (`RateCalculator`, `FreeShippingProgress`, `FieldOptimizer`, `WebhookSignature`, `LoginThrottle`, `SecurityHeaders`, `Money`) has zero WordPress dependencies and is unit-tested. The classes that touch WordPress mostly translate between hooks and that core.

**Hooks over template overrides.** Overridden WooCommerce templates go stale on every major WooCommerce release, which is the most common cause of broken stores. Product page, cart and checkout changes are made with actions and filters instead. If an override ever becomes unavoidable, it gets checked under WooCommerce → Status → Templates after each update.

**Classic checkout, not the block checkout.** Elementor Pro's checkout widget, the order bump (driven by `update_order_review`) and the field optimizer all build on the shortcode checkout. Provisioning sets this explicitly, and the plugin declares `cart_checkout_blocks` as incompatible so WooCommerce warns before anyone switches.

**Checkout never waits on a third party.** Carrier quotes use a 4-second timeout, a 30-minute cache and a 5-minute circuit breaker, falling back to table rates. Cloudflare purges are queued with Action Scheduler at `shutdown`. GA4 runs entirely client-side.

**Idempotency everywhere money moves.** Charges carry an idempotency key derived from the order key and token. Webhooks are signature-verified, cross-checked against the order key, and de-duplicated by event ID. Refunds carry their own key.

**Edge caching with surgical invalidation.** Anonymous HTML is cached at Cloudflare for 4 hours. When a product's price, stock or content changes, only the affected product, its categories, the shop page and the home page are purged. Sessions are identified by cookies, so carts are never cached.

## Request paths

| Request | Served by |
|---|---|
| Anonymous product page | Cloudflare edge (HIT) → origin only on MISS |
| Product page with items in cart | Origin (bypass via `woocommerce_items_in_cart` cookie) |
| `/?wc-ajax=update_order_review` | Origin, uncached; runs OrderBump::sync, the shipping methods, GatewayRules |
| `/wc-api/harbor_pay` | WebhookController (signature → order lookup → idempotent state change) |
| `/wp-login.php` POST | Cloudflare rate limit → LoginThrottle → WordPress auth |
