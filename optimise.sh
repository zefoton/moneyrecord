#!/usr/bin/env bash
# Cache Laravel config, routes, views and events.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

if [[ -f .env ]]; then
    set -a; source .env; set +a
fi

echo "▸ Building caches…"
if docker compose version >/dev/null 2>&1 && docker compose ps --status running 2>/dev/null | grep -q php; then
    docker compose exec -T php php artisan config:cache
    docker compose exec -T php php artisan route:cache
    docker compose exec -T php php artisan view:cache
    docker compose exec -T php php artisan event:cache
    echo "▸ Rebuilding image for production opcache settings…"
    docker compose build php
    docker compose up -d --force-recreate php queue scheduler
    echo "▸ Restarting nginx so it re-resolves the php upstream…"
    docker compose restart nginx
else
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    php artisan event:cache
fi

echo "✓ Optimised."
