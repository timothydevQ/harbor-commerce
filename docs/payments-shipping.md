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

### Testing payments

| Scenario | How |
|---|---|
| Success | Card `4242 4242 4242 4242` in test mode |
| Webhook | `php -r` with `WebhookSignature::sign()` → `curl -H "Harbor-Signature: …" -d @event.json http://localhost:8080/wc-api/harbor_pay` |
| Replay protection | Send the same event twice and check that only one order note appears |
| Stripe | `stripe listen --forward-to localhost:8080/?wc-api=wc_stripe` with the Stripe CLI |

## Shipping

### Zones (`scripts/setup-shipping.sh`)

| Zone | Methods |
|---|---|
| Michigan | Harbor Carrier Rates · Free shipping (≥ $75) · Local pickup |
| United States | Harbor Carrier Rates · Free shipping (≥ $75) |
| Canada | Harbor Carrier Rates |

### Rate engine

1. Each cart line becomes parcels. Boxed items ship one per unit, and small items (< 1 lb, < 200 in³) are consolidated.
2. **Billable weight** = max(actual, L×W×H ÷ 139), rounded up per parcel, capped at 50 lb.
3. If the carrier API is configured, live rates come from it, with a 4 s timeout, a 30-minute cache and a 5-minute circuit breaker on failure.
4. Otherwise rates come from the zone table: `base + (lb − 1) × per_lb` per parcel, plus the handling fee.
5. Each rate's label includes an **arrival date**, calculated from the same-day cutoff (2 pm) plus transit business days.
6. When free shipping is unlocked, paid *standard* rates are hidden. Express and pickup stay available.

```bash
wp harbor quote --zone=domestic --weight=3.1 --dims=24x13x10
```

### Carrier API contract

Set `CARRIER_API_URL` and `CARRIER_API_KEY`. The adapter POSTs `{origin, destination, parcels, units}` and expects `{rates: [{service, amount, estimated_days, carrier}]}`. That's the common shape behind Shippo, EasyPost and ShipStation, so a 20-line mapping in `CarrierClient::rates()` is enough to switch providers.

### Fulfilment

Add the carrier and tracking number in the order sidebar. This adds a customer-visible order note, puts a tracking link in the Completed email, and shows a "Track package" button in My Account. Supported carriers: USPS, UPS, FedEx, DHL and Canada Post.
