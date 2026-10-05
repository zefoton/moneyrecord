#!/usr/bin/env bash
# Cache Laravel config, routes, views and events.
#
# Run this after deploying. In development you almost never want it, because
# cached config/routes would hide your edits — use ./restart.sh there.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

echo "▸ Building caches…"
docker compose exec -T php php artisan config:cache
docker compose exec -T php php artisan route:cache
docker compose exec -T php php artisan view:cache
docker compose exec -T php php artisan event:cache

echo "▸ Rebuilding image for production opcache settings…"
docker compose build php
docker compose up -d --force-recreate php queue scheduler

# Recreating the php container gives it a new IP; nginx resolves fastcgi_pass
# once at startup, so it has to be restarted or every page returns 502.
echo "▸ Restarting nginx so it re-resolves the php upstream…"
docker compose restart nginx

# Wait until the app answers again.
for i in $(seq 1 30); do
    if curl -fsS -o /dev/null --max-time 3 "http://127.0.0.1:${APP_PORT:-9797}/"; then
        echo "✓ Optimised."
        exit 0
    fi
    sleep 2
done

echo "✗ Aplikasi belum merespons. Periksa: docker compose logs php nginx" >&2
exit 1
