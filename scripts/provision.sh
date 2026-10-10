#!/usr/bin/env bash
# Idempotent store provisioning via WP-CLI. Runs inside the `cli` container:
#   docker compose run --rm cli bash /scripts/provision.sh
set -euo pipefail

: "${SITE_URL:=http://localhost:8080}"
: "${SITE_TITLE:=Harbor & Pine}"
: "${ADMIN_USER:=admin}"
: "${ADMIN_EMAIL:=admin@harbor.local}"
: "${ADMIN_PASSWORD:?Set ADMIN_PASSWORD in .env}"

wp() { command wp --path=/var/www/html "$@"; }

echo "==> Core install"
if ! wp core is-installed 2>/dev/null; then
  wp core install --url="$SITE_URL" --title="$SITE_TITLE" \
    --admin_user="$ADMIN_USER" --admin_email="$ADMIN_EMAIL" --admin_password="$ADMIN_PASSWORD" --skip-email
fi

echo "==> Permalinks, timezone, housekeeping"
wp rewrite structure '/%postname%/' --hard
wp option update timezone_string 'America/New_York'
wp option update blog_public 0            # discourage indexing until launch
wp option update default_comment_status closed
wp plugin delete hello akismet 2>/dev/null || true

echo "==> Plugins (installed by Composer; activated here)"
# Order matters: WooCommerce before anything that extends it.
wp plugin activate woocommerce elementor redis-cache
wp plugin activate woocommerce-gateway-stripe woocommerce-paypal-payments || echo "   (gateway plugins missing — run composer install)"
wp plugin activate harbor-store-core

echo "==> Theme"
wp theme activate harbor-elementor

echo "==> Redis object cache"
wp redis enable || true

echo "==> WooCommerce store settings"
wp option update woocommerce_store_address "100 Harbor Way"
wp option update woocommerce_store_city "Howell"
wp option update woocommerce_default_country "US:MI"
wp option update woocommerce_store_postcode "48843"
wp option update woocommerce_currency "USD"
wp option update woocommerce_calc_taxes "yes"
wp option update woocommerce_enable_guest_checkout "yes"            # guest checkout = fewer abandoned carts
