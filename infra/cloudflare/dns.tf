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
  type     = "MX"
  content  = each.value.host
  priority = each.value.priority
  proxied  = false
}

# Email authentication — order confirmation emails land in inboxes, not spam.
resource "cloudflare_record" "spf" {
  zone_id = local.zone_id
  name    = "@"
  type    = "TXT"
  content = var.spf
}

resource "cloudflare_record" "dmarc" {
  zone_id = local.zone_id
  name    = "_dmarc"
  type    = "TXT"
  content = "v=DMARC1; p=quarantine; rua=mailto:dmarc@${var.domain}; adkim=s; aspf=s"
}

# Only Let's Encrypt / Cloudflare-issued certificates for this domain.
resource "cloudflare_record" "caa" {
  for_each = toset(["letsencrypt.org", "pki.goog", "digicert.com"])
  zone_id  = local.zone_id
  name     = "@"
  type     = "CAA"
  data {
    flags = 0
    tag   = "issue"
    value = each.value
  }
}
