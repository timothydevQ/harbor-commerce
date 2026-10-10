#!/usr/bin/env bash
# Creates shipping zones and attaches the Harbor carrier-rate method + free shipping.
set -euo pipefail
wp() { command wp --path=/var/www/html --user="${ADMIN_USER:-admin}" "$@"; }

zone_id() { wp wc shipping_zone list --format=json | php -r '$z=json_decode(stream_get_contents(STDIN),true); foreach($z as $r){ if($r["name"]===$argv[1]){echo $r["id"];} }' "$1"; }

ensure_zone() {
  local name="$1" order="$2"
  local id; id="$(zone_id "$name")"
  if [[ -z "$id" ]]; then
    id="$(wp wc shipping_zone create --name="$name" --order="$order" --porcelain)"
  fi
  echo "$id"
}

# Zone 1: Michigan (local — cheapest, plus local pickup)
MI="$(ensure_zone 'Michigan' 1)"
wp wc shipping_zone_location update "$MI" --body='[{"code":"US:MI","type":"state"}]' >/dev/null 2>&1 || true

# Zone 2: Continental US
US="$(ensure_zone 'United States' 2)"
wp wc shipping_zone_location update "$US" --body='[{"code":"US","type":"country"}]' >/dev/null 2>&1 || true

# Zone 3: Canada
CA="$(ensure_zone 'Canada' 3)"
wp wc shipping_zone_location update "$CA" --body='[{"code":"CA","type":"country"}]' >/dev/null 2>&1 || true

add_method() {
  local zone="$1" method="$2"
  if ! wp wc shipping_zone_method list "$zone" --format=csv --fields=method_id | grep -q "^$method$"; then
    wp wc shipping_zone_method create "$zone" --method_id="$method" >/dev/null
  fi
}

for z in "$MI" "$US" "$CA"; do add_method "$z" harbor_carrier_rate; done
for z in "$MI" "$US"; do add_method "$z" free_shipping; done
add_method "$MI" local_pickup

echo "Shipping zones ready: MI=$MI US=$US CA=$CA"
