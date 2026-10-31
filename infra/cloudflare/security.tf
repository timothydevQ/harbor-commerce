# WAF custom rules + rate limiting tuned for WordPress/WooCommerce attack traffic.

resource "cloudflare_ruleset" "waf_custom" {
  zone_id = local.zone_id
  name    = "Harbor WAF custom rules"
  kind    = "zone"
  phase   = "http_request_firewall_custom"

  rules {
    description = "Block XML-RPC (brute force + pingback DDoS)"
    expression  = "(http.request.uri.path eq \"/xmlrpc.php\")"
    action      = "block"
    enabled     = true
  }

  rules {
    description = "Block sensitive files and PHP execution in uploads"
    expression  = "(http.request.uri.path contains \"/wp-config\") or (http.request.uri.path contains \"/.env\") or (http.request.uri.path contains \"/.git\") or (starts_with(http.request.uri.path, \"/wp-content/uploads/\") and http.request.uri.path.extension eq \"php\")"
    action      = "block"
    enabled     = true
  }

  rules {
    description = "Challenge admin/login outside allowed countries"
    expression  = "((starts_with(http.request.uri.path, \"/wp-admin\") and not http.request.uri.path eq \"/wp-admin/admin-ajax.php\") or http.request.uri.path eq \"/wp-login.php\") and not ip.geoip.country in {${join(" ", formatlist("\"%s\"", var.admin_allow_countries))}}"
    action      = "managed_challenge"
    enabled     = true
  }

  rules {
    description = "Block user enumeration via REST + author scans"
    expression  = "(starts_with(http.request.uri.path, \"/wp-json/wp/v2/users\") and not http.cookie contains \"wordpress_logged_in_\") or (http.request.uri.query contains \"author=\" and not starts_with(http.request.uri.path, \"/wp-admin\"))"
    action      = "block"
    enabled     = true
  }

  rules {
    description = "Challenge obvious bots hitting checkout (card testing)"
    expression  = "(http.request.uri.query contains \"wc-ajax=checkout\" or starts_with(http.request.uri.path, \"/wp-json/wc/store/v1/checkout\")) and cf.client.bot eq false and cf.threat_score gt 10"
    action      = "managed_challenge"
    enabled     = true
  }
}

# Plan limits: Free = 1 rule, 10s period; Pro = 2 rules, up to 60s; Business+ = more. Adjust period/count to your plan.
resource "cloudflare_ruleset" "rate_limit" {
  zone_id = local.zone_id
  name    = "Harbor rate limits"
  kind    = "zone"
  phase   = "http_ratelimit"

  rules {
    description = "Login brute force"
    expression  = "(http.request.uri.path eq \"/wp-login.php\" or http.request.uri.path eq \"/my-account/\") and http.request.method eq \"POST\""
    action      = "block"
    ratelimit {
      characteristics     = ["ip.src", "cf.colo.id"]
      period              = 60
      requests_per_period = 5
      mitigation_timeout  = 600
    }
    enabled = true
  }

  rules {
    description = "Card-testing: checkout submissions per IP"
    expression  = "(http.request.uri.query contains \"wc-ajax=checkout\" or starts_with(http.request.uri.path, \"/wp-json/wc/store/v1/checkout\")) and http.request.method eq \"POST\""
    action      = "managed_challenge"
    ratelimit {
      characteristics     = ["ip.src", "cf.colo.id"]
      period              = 60
      requests_per_period = 6
      mitigation_timeout  = 600
    }
    enabled = true
  }
}
