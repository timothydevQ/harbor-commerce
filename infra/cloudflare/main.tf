# Cloudflare in front of GoDaddy hosting: DNS, TLS, edge HTML caching for WooCommerce,
# WAF custom rules and login rate limiting. Pinned to provider v4 (v5 renamed several resources).

terraform {
  required_version = ">= 1.6"
  required_providers {
    cloudflare = {
      source  = "cloudflare/cloudflare"
      version = "~> 4.40"
    }
  }
}

provider "cloudflare" {
  api_token = var.cloudflare_api_token
}

data "cloudflare_zone" "site" {
  name = var.domain
}

locals {
  zone_id = data.cloudflare_zone.site.id

  # Requests that must never be served from (or stored in) the edge cache.
  bypass_expression = join(" or ", [
    "starts_with(http.request.uri.path, \"/cart\")",
    "starts_with(http.request.uri.path, \"/checkout\")",
    "starts_with(http.request.uri.path, \"/my-account\")",
    "starts_with(http.request.uri.path, \"/wp-admin\")",
    "starts_with(http.request.uri.path, \"/wp-json\")",
    "starts_with(http.request.uri.path, \"/wc-api\")",
    "http.request.uri.path eq \"/wp-login.php\"",
    "http.request.uri.query contains \"wc-ajax\"",
    "http.request.uri.query contains \"add-to-cart\"",
    "http.request.uri.query contains \"preview=true\"",
    "http.request.uri.query contains \"ck=\"", # contact form error page: echoes the visitor's own input
    "http.cookie contains \"wordpress_logged_in_\"",
    "http.cookie contains \"woocommerce_items_in_cart\"",
    "http.cookie contains \"wp_woocommerce_session_\"",
    "http.request.method ne \"GET\"",
  ])
}
