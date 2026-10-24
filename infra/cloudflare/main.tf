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

