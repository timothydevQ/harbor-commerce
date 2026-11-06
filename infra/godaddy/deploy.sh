#!/usr/bin/env bash
# Zero-surprise deploy to GoDaddy cPanel / Managed WordPress over SSH.
#
#   ./infra/godaddy/deploy.sh staging|production [--dry-run]
#
# Ships only code we own (custom plugin + child theme + Composer-managed plugins), never
# uploads or wp-config. Takes a DB backup first, runs DB migrations via WP-CLI, flushes
# caches, purges Cloudflare and smoke-tests the storefront. Rolls the release back on failure.
set -euo pipefail

ENV="${1:?usage: deploy.sh staging|production [--dry-run]}"
DRY="${2:-}"
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
# shellcheck disable=SC1091
[[ -f "$ROOT/.env.$ENV" ]] && source "$ROOT/.env.$ENV" || source "$ROOT/.env"

: "${DEPLOY_HOST:?}" "${DEPLOY_USER:?}" "${DEPLOY_PATH:?}" "${SITE_URL:?}"
SSH="ssh -o BatchMode=yes ${DEPLOY_USER}@${DEPLOY_HOST}"
RSYNC_OPTS=(-az --delete --checksum --exclude-from="$ROOT/infra/godaddy/rsync-exclude.txt")
[[ "$DRY" == "--dry-run" ]] && RSYNC_OPTS+=(--dry-run --itemize-changes)
STAMP="$(date +%Y%m%d-%H%M%S)"

log() { printf '\033[1;32m==>\033[0m %s\n' "$*"; }

if [[ "$ENV" == "production" && "$DRY" != "--dry-run" ]]; then
  read -r -p "Deploy to PRODUCTION ($SITE_URL)? type 'ship it': " ok
  [[ "$ok" == "ship it" ]] || { echo "aborted"; exit 1; }
fi

log "Build: composer (no-dev) + theme assets"
( cd "$ROOT" && composer install --no-dev --optimize-autoloader --no-interaction --quiet )
( cd "$ROOT/wp-content/themes/harbor-elementor" && npm ci --silent && npm run build --silent )

log "Preflight on server"
$SSH "cd $DEPLOY_PATH && wp core is-installed && wp --version && php -v | head -1"

log "Backup database + current code → ~/backups/$STAMP"
$SSH "mkdir -p ~/backups/$STAMP && cd $DEPLOY_PATH \
  && wp db export ~/backups/$STAMP/db.sql --quiet \
  && tar -czf ~/backups/$STAMP/code.tgz wp-content/plugins wp-content/themes wp-content/mu-plugins 2>/dev/null || true"

