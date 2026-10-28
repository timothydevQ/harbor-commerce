output "zone_id" {
  description = "Put this in CF_ZONE_ID for the plugin's cache purge."
  value       = local.zone_id
}

output "nameservers" {
  description = "Set these as custom nameservers at GoDaddy (Domain → DNS → Nameservers → Change)."
  value       = data.cloudflare_zone.site.name_servers
}
