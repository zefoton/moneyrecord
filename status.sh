#!/usr/bin/env bash
# Melihat status & log container.
set -euo pipefail
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"
COMPOSE="docker compose -f ${APP_DIR}/docker-compose.yml"

echo "▸ Status container:"
$COMPOSE ps

PORT="${APP_PORT:-9797}"
echo ""
if curl -fsS -o /dev/null --max-time 3 "http://127.0.0.1:${PORT}/"; then
  printf '\033[0;32m✓ HTTP OK — http://127.0.0.1:%s\033[0m\n' "$PORT"
else
  printf '\033[0;31m✗ HTTP tidak merespons di port %s\033[0m\n' "$PORT"
fi

echo ""
echo "▸ Log (50 baris terakhir):"
$COMPOSE logs --tail=50