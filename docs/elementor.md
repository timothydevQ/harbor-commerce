# Elementor

## Setup

- **Theme:** Hello Elementor (parent) + Harbor Elementor (child). Hello is the lightest base Elementor supports.
- **Global Colors** (Site Settings) should reference the theme tokens so Elementor and WooCommerce stay in sync:

| Global | Value | Token |
|---|---|---|
| Primary | `#2f5d50` | `--harbor-accent` |
| Secondary | `#e6efe9` | `--harbor-accent-soft` |
| Text | `#1b2420` | `--harbor-ink` |
| Accent | `#a3361f` | `--harbor-sale` |

- **Global Fonts:** Inter, which is self-hosted. Google Fonts are disabled in the theme.
- Performance settings are applied on theme activation (`inc/elementor/loader.php`): external CSS files, optimized markup, inline SVG icons, and no default colour or typography schemes.

## Custom widgets (category "Harbor Store")

| Widget | Use | Notes |
|---|---|---|
| **Trust Badges** | Home, product and landing pages | Repeater of icon, title and text. Responsive columns. Icon colour and typography controls |
| **Free Shipping Bar** | Header, side cart, landing pages | Renders the plugin shortcode, so the logic stays in one place and it updates live via cart fragments. Shows a preview state in the editor |
| **Product Hero** | Campaign landing pages | Bound to a real product: live price, rating, stock and AJAX add-to-cart, so promo pages never show stale prices. Image is loaded eagerly with `fetchpriority=high` for LCP |

## Templates (Elementor Pro Theme Builder)

| Template | Display condition | Key widgets |
|---|---|---|
| Header | Entire site | Logo, Nav Menu, Search, `[harbor_cart_link]` shortcode, Free Shipping Bar (optional) |
| Footer | Entire site | Trust Badges, newsletter form, policy links |
| Single Product | All products | Product Images, Title, Rating, Price, Add to Cart, Product Meta, Tabs, Related. Plugin hooks (delivery estimate, low stock) fire inside the Add to Cart widget |
| Product Archive | Shop and categories | Archive Products with 3 columns and 24 per page |
| Landing: Campaign | Specific pages | Product Hero → Trust Badges → testimonials → FAQ |

Without Elementor Pro, the theme's WooCommerce hooks still produce a complete, styled product page and checkout.

## Rules

1. **Never hard-code prices or stock in Elementor text widgets.** Use Product Hero or WooCommerce widgets.
2. Keep one H1 per page, and don't use headings purely for styling.
3. Check **Mobile** in the responsive editor before publishing. Most traffic is mobile.
4. Under 60 widgets per page and no nested inner sections more than 2 levels deep. Containers (flexbox) only.
5. Export templates to `elementor-templates/` (JSON) so layouts are version-controlled alongside the code.
