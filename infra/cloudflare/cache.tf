# Cache Rules: cache anonymous WooCommerce HTML at the edge, bypass anything session-specific.
# The Harbor Store Core plugin purges product/category/shop URLs when price, stock or content changes.

resource "cloudflare_ruleset" "cache" {
  zone_id = local.zone_id
  name    = "Harbor cache rules"
  kind    = "zone"
  phase   = "http_request_cache_settings"

  # 1. Never cache carts, checkout, accounts, admin, APIs, logged-in users or shoppers with a cart.
  rules {
    description = "Bypass: dynamic WooCommerce + logged-in"
    expression  = local.bypass_expression
    action      = "set_cache_settings"
    action_parameters {
      cache = false
    }
    enabled = true
  }

  # 2. Fingerprinted theme assets and uploads — cache for a year.
  rules {
    description = "Static assets: 1 year"
    expression  = "(http.request.uri.path.extension in {\"css\" \"js\" \"woff2\" \"webp\" \"avif\" \"jpg\" \"jpeg\" \"png\" \"svg\" \"gif\" \"ico\"})"
    action      = "set_cache_settings"
    action_parameters {
      cache = true
      edge_ttl {
        mode    = "override_origin"
        default = 31536000
      }
      browser_ttl {
        mode    = "override_origin"
        default = 31536000
      }
    }
    enabled = true
  }

  # 3. Everything else (home, shop, categories, product pages, blog) for anonymous visitors.
  rules {
    description = "Anonymous HTML: edge cache"
    expression  = "(http.request.method eq \"GET\") and not (${local.bypass_expression})"
    action      = "set_cache_settings"
    action_parameters {
      cache = true
      edge_ttl {
        mode    = "override_origin"
        default = var.edge_html_ttl
      }
      browser_ttl {
        mode = "bypass" # browsers revalidate; the edge does the caching
      }
      serve_stale {
        disable_stale_while_updating = false
      }
      cache_key {
        ignore_query_strings_order = true
        custom_key {
          # Marketing params don't change the page — strip them from the key for a far higher hit rate.
          query_string {
            exclude = ["utm_source", "utm_medium", "utm_campaign", "utm_term", "utm_content", "gclid", "fbclid", "msclkid"]
          }
        }
      }
    }
    enabled = true
  }
}
