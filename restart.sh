#!/usr/bin/env bash
# Restart cepat: stop lalu start lagi.
set -euo pipefail
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"
COMPOSE="docker compose -f ${APP_DIR}/docker-compose.yml"
echo "▸ Me-restart container..."
$COMPOSE restart
echo "▸ Clear cache Laravel..."
$COMPOSE exec -T php php artisan optimize:clear >/dev/null 2>&1 || true
echo "✓ Restart selesai."