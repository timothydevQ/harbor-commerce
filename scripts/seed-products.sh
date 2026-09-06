#!/usr/bin/env bash
# Seeds a small, realistic catalog: simple, variable, and an order-bump add-on.
set -euo pipefail
wp() { command wp --path=/var/www/html --user="${ADMIN_USER:-admin}" "$@"; }

exists() { [[ -n "$(wp wc product list --sku="$1" --field=id 2>/dev/null)" ]]; }

cat_id() {
  local name="$1"
  local id; id="$(wp wc product_cat list --search="$name" --field=id | head -n1)"
  [[ -z "$id" ]] && id="$(wp wc product_cat create --name="$name" --porcelain)"
  echo "$id"
}

PACKS="$(cat_id 'Packs')"; CAMP="$(cat_id 'Camp Kitchen')"; CARE="$(cat_id 'Gear Care')"

simple() { # sku name price sale weight(lb) LxWxH(in) category short_description
  local sku="$1"
  exists "$sku" && { echo "  skip $sku"; return; }
  IFS=x read -r L W H <<<"$6"
  wp wc product create --sku="$sku" --name="$2" --type=simple --regular_price="$3" ${4:+--sale_price="$4"} \
    --weight="$5" --dimensions="{\"length\":\"$L\",\"width\":\"$W\",\"height\":\"$H\"}" \
    --categories="[{\"id\":$7}]" --short_description="$8" \
    --manage_stock=true --stock_quantity=40 --porcelain >/dev/null
  echo "  + $2"
}

simple HP-DAYPACK-22  "Ridgeline 22L Daypack"     89.00  ""     1.8  18x11x7  "$PACKS" "Weatherproof 22L pack with a padded laptop sleeve and lifetime warranty."
simple HP-ENAMEL-SET  "Enamel Camp Cook Set"      54.00  45.00  2.6  10x10x6  "$CAMP"  "Four-piece enamelware set. Oven, fire and dishwasher safe."
simple HP-FIRESTEEL   "Ferro Fire Starter"        14.00  ""     0.2  6x2x1    "$CAMP"  "12,000 strikes. Works wet."
simple HP-CARE-KIT    "Gear Care Kit"             19.00  ""     0.6  8x5x2    "$CARE"  "Wax, brush and patch kit — keeps packs and boots in shape."

# Variable product: colour × size
if ! exists HP-TRAIL-40; then
  PID="$(wp wc product create --sku=HP-TRAIL-40 --name='Trailhead 40L Pack' --type=variable \
    --categories="[{\"id\":$PACKS}]" --weight=3.1 \
    --dimensions='{"length":"24","width":"13","height":"10"}' \
    --short_description='Adjustable-torso 40L pack for overnights.' \
    --attributes='[{"name":"Color","options":["Moss","Slate","Rust"],"visible":true,"variation":true},{"name":"Torso","options":["S/M","M/L"],"visible":true,"variation":true}]' \
    --porcelain)"
  for c in Moss Slate Rust; do for t in "S/M" "M/L"; do
    wp wc product_variation create "$PID" --regular_price=159.00 --manage_stock=true --stock_quantity=15 \
      --sku="HP-TRAIL-40-${c^^}-${t//\//}" \
      --attributes="[{\"name\":\"Color\",\"option\":\"$c\"},{\"name\":\"Torso\",\"option\":\"$t\"}]" >/dev/null
  done; done
  echo "  + Trailhead 40L Pack (6 variations)"
fi

# Cross-sells / upsells drive average order value
DAY="$(wp wc product list --sku=HP-DAYPACK-22 --field=id)"
KIT="$(wp wc product list --sku=HP-CARE-KIT --field=id)"
FIRE="$(wp wc product list --sku=HP-FIRESTEEL --field=id)"
wp wc product update "$DAY" --cross_sell_ids="[$KIT,$FIRE]" >/dev/null
echo "Catalog seeded."
