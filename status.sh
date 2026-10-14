#!/usr/bin/env bash
# Melihat status Money Record (Docker + PostgreSQL)
set -euo pipefail
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

PORT="9797"

echo "▸ Memeriksa status Money Record (Docker)..."
echo ""

docker ps --filter "name=moneyrecord2_" --format "table {{.Names}}\t{{.Status}}\t{{.Ports}}"

echo ""
CODE="$(curl -s -o /dev/null -w '%{http_code}' --max-time 2 "http://127.0.0.1:${PORT}/" 2>/dev/null || echo "000")"
if [[ "$CODE" != "000" && -n "$CODE" ]]; then
  printf '\033[0;32m✓ HTTP OK (Status: %s) — http://127.0.0.1:%s\033[0m\n' "$CODE" "$PORT"
else
  printf '\033[0;31m✗ Port %s tidak merespons HTTP\033[0m\n' "$PORT"
fi

if docker ps --format '{{.Names}}' | grep -q '^moneyrecord2_postgres$'; then
  if docker exec -i moneyrecord2_postgres pg_isready -U moneyrecord_usr -d moneyrecord >/dev/null 2>&1; then
    printf '\033[0;32m✓ PostgreSQL AKTIF di container moneyrecord2_postgres\033[0m\n'
  else
    printf '\033[0;31m✗ PostgreSQL belum siap di moneyrecord2_postgres\033[0m\n'
  fi
fi