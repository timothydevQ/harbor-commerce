# Payments & shipping

## Payment gateways

| Gateway | Role | Configured by |
|---|---|---|
| Stripe (official plugin) | Cards and Apple/Google Pay express buttons | `scripts/provision.sh` (sandbox keys from `.env`) |
| **Harbor Pay** (custom) | Full custom-gateway implementation and reference | `src/Payments/*` |
| PayPal Payments | PayPal, Pay Later, Venmo | Connect in wp-admin (OAuth onboarding) |
| Bank transfer | B2B orders ≥ $500 only | `GatewayRules` |
| Cash on delivery | Disabled by default, never above $250 | `GatewayRules` |

### Harbor Pay lifecycle

```
Checkout JS ──hosted field──▶ processor ──▶ tok_xxx (single use)
   │
   └─ POST checkout (token only — no card data reaches WordPress)
          │
          ▼
   process_payment()
     POST /payment_intents  (Idempotency-Key: wc_{order}_{hash(token+order_key)})
          │
          ├─ succeeded        → payment_complete(), empty cart, thank-you page
          ├─ requires_action  → order pending, redirect to 3-D Secure
          ├─ processing       → order on-hold, wait for webhook
          └─ error            → friendly notice ("you have not been charged"), order note
          
   Processor ──signed webhook──▶ /wc-api/harbor_pay
     verify HMAC + 5-min timestamp tolerance → match order_id AND order_key
     → skip if event id already seen → apply: succeeded | payment_failed | refunded | dispute
```

**Refunds** go through the standard WooCommerce refund button and `process_refund()`, each with its own idempotency key.

**PCI scope:** with hosted fields and tokens, the site falls under SAQ A-EP. A redirect or iframe-only checkout would bring it down to SAQ A. Never log `$_POST` on checkout.

**Webhook setup:** point the processor at `https://DOMAIN/wc-api/harbor_pay` and put the signing secret in `HARBOR_PAY_SECRET` (wp-config, not the database).

