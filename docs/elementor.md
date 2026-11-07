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
