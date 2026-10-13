#!/usr/bin/env bash
# Melihat status & log container.
set -euo pipefail
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"
COMPOSE="docker compose -f ${APP_DIR}/docker-compose.yml"

PORT="${APP_PORT:-9797}"

if docker compose version >/dev/null 2>&1; then
  echo "▸ Status container:"
  $COMPOSE ps
else
  echo "▸ Mode: Local PHP Server (port ${PORT})"
  if [[ -f "${APP_DIR}/storage/logs/server.pid" ]]; then
    echo "  PID: $(cat "${APP_DIR}/storage/logs/server.pid" 2>/dev/null || echo '-')"
  fi
fi

echo ""
if curl -s -f -o /dev/null --max-time 3 "http://127.0.0.1:${PORT}/"; then
  printf '\033[0;32m✓ HTTP OK — http://127.0.0.1:%s\033[0m\n' "$PORT"
else
  printf '\033[0;31m✗ HTTP tidak merespons di port %s\033[0m\n' "$PORT"
fi

echo ""
echo "▸ Log (50 baris terakhir):"
if docker compose version >/dev/null 2>&1; then
  $COMPOSE logs --tail=50
elif [[ -f "${APP_DIR}/storage/logs/server.log" ]]; then
  tail -n 50 "${APP_DIR}/storage/logs/server.log"
fi