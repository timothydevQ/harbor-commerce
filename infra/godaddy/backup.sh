#!/usr/bin/env bash
# Pull a full backup (DB + uploads) from the GoDaddy server to ./backups/<env>-<date>/.
# Run nightly from CI or cron; GoDaddy's own backups are a second line, not the only one.
set -euo pipefail
ENV="${1:-production}"
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
# shellcheck disable=SC1091
[[ -f "$ROOT/.env.$ENV" ]] && source "$ROOT/.env.$ENV" || source "$ROOT/.env"
: "${DEPLOY_HOST:?}" "${DEPLOY_USER:?}" "${DEPLOY_PATH:?}"

DEST="$ROOT/backups/$ENV-$(date +%Y%m%d-%H%M)"
mkdir -p "$DEST"
ssh "${DEPLOY_USER}@${DEPLOY_HOST}" "cd $DEPLOY_PATH && wp db export - --quiet | gzip" > "$DEST/db.sql.gz"
rsync -az "${DEPLOY_USER}@${DEPLOY_HOST}:$DEPLOY_PATH/wp-content/uploads/" "$DEST/uploads/"
echo "Backup written to $DEST ($(du -sh "$DEST" | cut -f1))"
# Verify the dump isn't truncated.
gunzip -c "$DEST/db.sql.gz" | tail -n 1 | grep -q "Dump completed" && echo "DB dump verified ✓"
