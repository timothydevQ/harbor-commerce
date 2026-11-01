variable "cloudflare_api_token" {
  description = "Token with Zone:Read, DNS:Edit, Zone Settings:Edit, Cache Rules:Edit, Zone WAF:Edit."
  type        = string
  sensitive   = true
}

variable "domain" {
  description = "Apex domain, e.g. harborandpine.com (registered at GoDaddy, nameservers pointed to Cloudflare)."
  type        = string
}

variable "origin_ip" {
  description = "GoDaddy hosting server IPv4 (cPanel → Server Information, or Managed WordPress → Settings)."
  type        = string
}

variable "staging_ip" {
  description = "Staging server IP. Empty to skip."
  type        = string
  default     = ""
}

variable "mail_mx" {
  description = "MX records for email (e.g. Google Workspace / Microsoft 365)."
  type = list(object({
    host     = string
    priority = number
  }))
  default = []
}

variable "spf" {
  description = "SPF TXT value. Include your email provider and transactional mail (WooCommerce emails) senders."
  type        = string
  default     = "v=spf1 include:_spf.google.com include:sendgrid.net ~all"
}

variable "edge_html_ttl" {
  description = "Seconds to cache anonymous HTML at the edge. Product pages are purged on change by the plugin."
  type        = number
  default     = 14400
}

variable "admin_allow_countries" {
  description = "Countries allowed to reach wp-admin/wp-login without a challenge."
  type        = list(string)
  default     = ["US", "CA"]
}
