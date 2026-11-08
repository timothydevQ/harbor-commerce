#!/usr/bin/env bash
# Seeds the sample catalog (25 products, 6 categories, product photos) and the store's content
# pages and menus. Both steps are idempotent: re-running updates in place.
# Catalog data: scripts/catalog/products.php · photos and credits: scripts/catalog/images/
set -euo pipefail
wp() { command wp --path=/var/www/html --user="${ADMIN_USER:-admin}" "$@"; }

wp eval-file /scripts/catalog/seed.php
wp eval-file /scripts/catalog/pages.php
