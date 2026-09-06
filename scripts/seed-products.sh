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

