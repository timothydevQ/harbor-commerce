# UX & conversion playbook

Every feature targets a specific drop-off point in the customer journey. Measure each one with the GA4 funnel (`view_item → add_to_cart → view_cart → begin_checkout → add_shipping_info → add_payment_info → purchase`) before and after you change it.

## Journey map

| Stage | Customer question | What the store does |
|---|---|---|
| **Land** (home/campaign) | "Is this for me? Can I trust them?" | Announcement bar with the real shipping/returns offer · Trust Badges widget · Product Hero bound to live price/stock |
| **Browse** (shop/category) | "Which one?" | Square images (no layout shift) · "Save 20%" instead of a generic "Sale" badge · "From $159" for variable prices · first row eager-loaded for LCP |
| **Evaluate** (product page) | "Will it work for me? When does it arrive? What if I don't like it?" | Rating under the title · delivery window next to the button · free returns · real low-stock count (≤5, never fake) · tabs renamed *Details / Specs / Shipping & returns* · SKU/meta moved out of the buy box |
| **Decide** (add to cart) | "Did that work?" | AJAX add-to-cart with screen-reader announcement · cart count fragment · mobile sticky add-to-cart once the button scrolls out of view |
| **Cart** | "Is shipping going to cost a lot?" | Free-shipping progress bar with a "close" state at ≥70% · max 3 cross-sells · "Continue shopping" goes back to the last category |
| **Checkout** | "How long will this take? Is it safe?" | Email first · company removed · address line 2 and notes collapsed · autocomplete tokens · 16px inputs (no iOS zoom) · email typo fix · postcode-triggered shipping refresh · trust strip above the button · button shows the total · promo code tucked into a `<details>` |
| **Pay** | "Which way is easiest?" | Wallets first (Stripe Apple/Google Pay), then card, then PayPal · COD hidden above $250 · friendly decline messages that say "you have not been charged" |
| **Post-purchase** | "Where's my order?" | Delivery date on the shipping rate · tracking link in the Completed email and My Account |

## Average order value levers

1. **Free-shipping threshold** ($75 default). Set it about 30% above the current median order value, and check `view_cart` against `begin_checkout` to make sure the threshold isn't hurting conversion.
2. **Order bump.** A low-cost, high-attach item (the Gear Care Kit) at 15% off, shown only when it isn't already in the cart. Take rate can be reported from the `_harbor_order_bump` order item meta.
3. **Cross-sells** on the cart page, capped at 3.

## Principles

- **Honest urgency only.** Stock counts come from inventory, and there are no countdown timers or "12 people viewing" counters. Dark patterns erode trust and can breach FTC/CMA guidance.
- **Accessibility counts as conversion.** Visible focus rings, 48px touch targets, `aria-live` on cart changes and the free-shipping bar, focus moved to the error summary on checkout errors, and reduced-motion support.
- **Speed counts as conversion.** See budgets in [operations.md](operations.md#performance-budgets).

## A/B test backlog

| Hypothesis | Metric |
|---|---|
| Express checkout buttons on the product page beat cart-only | add_payment_info rate |
| A $65 free-shipping threshold lifts conversion more than it costs in shipping | profit per session |
| Order bump at 20% off vs 15% | bump take rate × margin |
| A single-column checkout on mobile, with no order summary until the bottom | begin_checkout → purchase |
