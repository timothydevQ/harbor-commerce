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

