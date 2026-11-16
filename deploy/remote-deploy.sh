#!/usr/bin/env bash
#
# Runs ON THE SERVER (Hostinger) — called by .github/workflows/deploy.yml.
# Zero-downtime release layout:
#
#   ~/domains/classypizza786.ca/
#     public_html -> app/current/public   (web root symlink)
#     app/
#       current -> releases/<id>           (live release)
#       releases/<id>/                     (one folder per deploy, last 5 kept)
#       shared/.env                        (production config — never in git)
#       shared/storage/                    (uploads, logs, sessions — persists)
#
# Usage: remote-deploy.sh <release-id> <path-to-release-tarball>
set -euo pipefail

RELEASE_ID="$1"
ARCHIVE="$2"

PHP="${PHP_BIN:-/opt/alt/php83/usr/bin/php}"
DOMAIN_DIR="$HOME/domains/classypizza786.ca"
BASE="$DOMAIN_DIR/app"
SHARED="$BASE/shared"
RELEASE="$BASE/releases/$RELEASE_ID"
KEEP=5

log() { printf '\n\033[1;33m▸ %s\033[0m\n' "$*"; }

[ -f "$SHARED/.env" ] || { echo "Missing $SHARED/.env — create it before deploying." >&2; exit 1; }

log "Unpacking release $RELEASE_ID"
mkdir -p "$RELEASE"
tar -xzf "$ARCHIVE" -C "$RELEASE"
rm -f "$ARCHIVE"

log "Linking shared .env and storage"
mkdir -p "$SHARED/storage"/{app/public,framework/{cache/data,sessions,views},logs}
rm -rf "$RELEASE/storage"
ln -s "$SHARED/storage" "$RELEASE/storage"
ln -sfn "$SHARED/.env" "$RELEASE/.env"
mkdir -p "$RELEASE/bootstrap/cache"
ln -sfn "$SHARED/storage/app/public" "$RELEASE/public/storage"

cd "$RELEASE"

log "Running migrations"
"$PHP" artisan migrate --force

log "Caching config, routes, views and events"
"$PHP" artisan optimize:clear
"$PHP" artisan optimize

log "Switching live release"
ln -sfn "$RELEASE" "$BASE/current.tmp"
mv -Tf "$BASE/current.tmp" "$BASE/current"

# Web root → current release (first deploy replaces Hostinger's placeholder folder).
if [ ! -L "$DOMAIN_DIR/public_html" ]; then
    if [ -d "$DOMAIN_DIR/public_html" ]; then
        mv "$DOMAIN_DIR/public_html" "$DOMAIN_DIR/public_html.bak-$(date +%Y%m%d%H%M%S)"
    fi
    ln -s "$BASE/current/public" "$DOMAIN_DIR/public_html"
fi

"$PHP" artisan cache:clear >/dev/null 2>&1 || true

log "Cleaning old releases (keeping $KEEP)"
cd "$BASE/releases"
ls -1t | tail -n +$((KEEP + 1)) | xargs -r rm -rf --

log "Deployed $RELEASE_ID ✓"
