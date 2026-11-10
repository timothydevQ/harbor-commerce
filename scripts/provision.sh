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
wp option update woocommerce_enable_checkout_login_reminder "yes"
wp option update woocommerce_enable_signup_and_login_from_checkout "yes"
wp option update woocommerce_registration_generate_password "no"       # customers choose their password (no email round-trip)
wp option update woocommerce_enable_myaccount_registration "yes"     # "Create account" on My Account
wp option update woocommerce_enable_ajax_add_to_cart "yes"
wp option update woocommerce_cart_redirect_after_add "no"
wp option update woocommerce_coming_soon "no" 2>/dev/null || true
# Only force SSL checkout when the site is served over HTTPS (local Docker is plain HTTP).
if [[ "$SITE_URL" == https://* ]]; then FORCE_SSL=yes; else FORCE_SSL=no; fi
wp option update woocommerce_force_ssl_checkout "$FORCE_SSL" 2>/dev/null || true
wp option update woocommerce_custom_orders_table_enabled "yes"      # HPOS

echo "==> Core WooCommerce pages"
wp wc tool run install_pages --user="$ADMIN_USER" >/dev/null || true

echo "==> Classic cart/checkout (needed for Elementor widgets, order bump and checkout field optimisation)"
CART_ID="$(wp option get woocommerce_cart_page_id)"
CHECKOUT_ID="$(wp option get woocommerce_checkout_page_id)"
wp post update "$CART_ID" --post_content='<!-- wp:shortcode -->[woocommerce_cart]<!-- /wp:shortcode -->'
wp post update "$CHECKOUT_ID" --post_content='<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->'

echo "==> Shipping zones"
bash /scripts/setup-shipping.sh

echo "==> Payment gateways (sandbox: empty api_base = built-in test processor, no real charges)"
wp option update woocommerce_harbor_pay_settings --format=json \
  '{"enabled":"yes","title":"Card (Harbor Pay)","description":"Pay securely by card.","testmode":"yes","api_base":""}'
wp option update woocommerce_cod_settings --format=json '{"enabled":"no"}'
if [[ -n "${STRIPE_TEST_SECRET_KEY:-}" ]]; then
  # Build JSON with PHP so keys are escaped correctly.
  STRIPE_JSON="$(php -r 'echo json_encode(["enabled"=>"yes","testmode"=>"yes","test_publishable_key"=>getenv("STRIPE_TEST_PUBLISHABLE_KEY"),"test_secret_key"=>getenv("STRIPE_TEST_SECRET_KEY"),"payment_request"=>"yes"]);')"
  wp option update woocommerce_stripe_settings --format=json "$STRIPE_JSON"
fi

echo "==> Harbor Store Core settings"
wp option update harbor_store_core --format=json '{
  "free_shipping_threshold": 75,
  "order_bump_product_sku": "HP-CARE-KIT",
  "order_bump_discount_pct": 15,
  "disable_cart_fragments_outside_shop": true,
  "login_max_attempts": 5,
  "login_lockout_minutes": 15,
  "ga4_measurement_id": ""
}'

echo "==> Sample catalog"
bash /scripts/seed-products.sh

wp cache flush
echo "Done. Store: $SITE_URL  |  Admin: $SITE_URL/wp-admin  |  Mail: http://localhost:8025"
