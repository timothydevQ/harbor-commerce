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
