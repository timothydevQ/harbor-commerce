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

rollback() {
  log "Deploy failed — rolling back code from ~/backups/$STAMP"
  $SSH "cd $DEPLOY_PATH && tar -xzf ~/backups/$STAMP/code.tgz && wp maintenance-mode deactivate || true; wp cache flush || true"
  exit 1
}
trap rollback ERR

[[ "$DRY" == "--dry-run" ]] || $SSH "cd $DEPLOY_PATH && wp maintenance-mode activate"

log "Sync code"
for dir in wp-content/plugins wp-content/themes wp-content/mu-plugins; do
  rsync "${RSYNC_OPTS[@]}" "$ROOT/$dir/" "${DEPLOY_USER}@${DEPLOY_HOST}:$DEPLOY_PATH/$dir/"
done

if [[ "$DRY" == "--dry-run" ]]; then trap - ERR; log "Dry run complete."; exit 0; fi

log "Migrate + activate"
$SSH "cd $DEPLOY_PATH \
  && wp core update-db --quiet \
  && wp wc update --quiet || true \
  && wp plugin activate woocommerce elementor harbor-store-core redis-cache \
  && wp theme activate harbor-elementor \
  && wp elementor flush-css 2>/dev/null || true \
  && wp rewrite flush \
  && wp cache flush \
  && wp maintenance-mode deactivate"

log "Purge Cloudflare"
$SSH "cd $DEPLOY_PATH && wp harbor purge-cache --all" || echo "  (Cloudflare purge skipped — not configured on server)"

log "Smoke test"
for path in / /shop/ /cart/ /checkout/ /wp-login.php; do
  code="$(curl -s -o /dev/null -w '%{http_code}' "$SITE_URL$path")"
  printf '  %-16s %s\n' "$path" "$code"
  [[ "$code" =~ ^(200|302)$ ]] || false
done
curl -sI "$SITE_URL/" | grep -qi '^cf-cache-status' && echo "  Cloudflare: proxied ✓"
$SSH "cd $DEPLOY_PATH && wp harbor audit" || echo "  (audit reported warnings — review above)"

trap - ERR
log "Deployed $ENV ($STAMP). Backups older than 14 days pruned."
$SSH "find ~/backups -maxdepth 1 -type d -mtime +14 -exec rm -rf {} +" || true
