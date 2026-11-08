# Zone-level TLS, protocol and performance settings.

resource "cloudflare_zone_settings_override" "site" {
  zone_id = local.zone_id

  settings {
    # Full (strict) requires a valid cert on the GoDaddy origin (AutoSSL or a Cloudflare Origin CA cert).
    ssl                      = "strict"
    always_use_https         = "on"
    automatic_https_rewrites = "on"
    min_tls_version          = "1.2"
    tls_1_3                  = "on"
    opportunistic_encryption = "on"

    http3             = "on"
    zero_rtt          = "off" # 0-RTT replays are risky for POST-heavy checkout flows
    brotli            = "on"
    early_hints       = "on"
    rocket_loader     = "off" # breaks WooCommerce checkout + payment iframes
    email_obfuscation = "on"
    browser_check     = "on"
    security_level    = "medium"
    browser_cache_ttl = 0 # respect origin Cache-Control

    minify {
      css  = "off" # assets are already minified by esbuild; double minification causes subtle bugs
      js   = "off"
      html = "off"
    }

    security_header {
      enabled            = true
      max_age            = 31536000
      include_subdomains = true
      preload            = false # enable only once every subdomain is HTTPS-only
      nosniff            = true
    }
  }
}

# Tiered cache: fewer origin hits for a small shared-hosting origin.
resource "cloudflare_tiered_cache" "site" {
  zone_id    = local.zone_id
  cache_type = "smart"
}
