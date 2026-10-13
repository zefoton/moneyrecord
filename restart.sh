#!/usr/bin/env bash
# Restart cepat: stop lalu start lagi.
#
# Membersihkan cache config/route/view supaya perubahan .env dan kode langsung
# terlihat. Untuk produksi pakai ./optimise.sh, bukan script ini.
set -euo pipefail
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"
COMPOSE="docker compose -f ${APP_DIR}/docker-compose.yml"

if docker compose version >/dev/null 2>&1; then
  echo "▸ Me-restart container..."
  $COMPOSE restart

  echo "▸ Clear cache Laravel..."
  $COMPOSE exec -T php php artisan optimize:clear >/dev/null 2>&1 || true

  echo "✓ Restart selesai."
else
  exec "${APP_DIR}/start.sh" restart
fi