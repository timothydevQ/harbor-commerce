# DNS — proxied (orange cloud) so traffic gets CDN, WAF and hides the GoDaddy origin IP.

resource "cloudflare_record" "apex" {
  zone_id = local.zone_id
  name    = "@"
  type    = "A"
  content = var.origin_ip
  proxied = true
  comment = "GoDaddy origin"
}

resource "cloudflare_record" "www" {
  zone_id = local.zone_id
  name    = "www"
  type    = "CNAME"
  content = var.domain
  proxied = true
}

resource "cloudflare_record" "staging" {
  count   = var.staging_ip == "" ? 0 : 1
  zone_id = local.zone_id
  name    = "staging"
  type    = "A"
  content = var.staging_ip
  proxied = true
}

resource "cloudflare_record" "mx" {
  for_each = { for mx in var.mail_mx : mx.host => mx }
  zone_id  = local.zone_id
  name     = "@"
