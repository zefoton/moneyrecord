#!/usr/bin/env bash
# Melihat status Money Record (HTTP + PostgreSQL)
set -euo pipefail
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

if [[ -f .env ]]; then
  set -a; source .env; set +a
fi

PORT="${APP_PORT:-9797}"
PID_FILE="${APP_DIR}/storage/logs/server.pid"
LOG_FILE="${APP_DIR}/storage/logs/server.log"

PG_PORT="${DB_PORT:-5433}"
PG_HOST="${DB_HOST:-127.0.0.1}"
PG_USER="${DB_USERNAME:-moneyrecord_usr}"
PG_PASS="${DB_PASSWORD:-MrSecure_PgPass_2026!}"
PG_NAME="${DB_DATABASE:-moneyrecord}"

echo "▸ Memeriksa status Money Record..."
PID="-"
IS_RUNNING=false

if [[ -f "$PID_FILE" ]]; then
  PID="$(cat "$PID_FILE" 2>/dev/null || echo '-')"
  if [[ "$PID" != "-" ]] && kill -0 "$PID" 2>/dev/null; then
    IS_RUNNING=true
  fi
fi

if ! $IS_RUNNING; then
  if command -v fuser >/dev/null 2>&1; then
    ALT_PID="$(fuser "${PORT}/tcp" 2>/dev/null || true)"
    if [[ -n "$ALT_PID" ]]; then
      IS_RUNNING=true
      PID="$ALT_PID"
    fi
  fi
fi

if $IS_RUNNING; then
  printf '\033[0;32m✓ Server HTTP AKTIF (PID: %s, Port: %s)\033[0m\n' "$PID" "$PORT"
else
  printf '\033[0;31m✗ Server HTTP TIDAK BERJALAN\033[0m\n'
fi

CODE="$(curl -s -o /dev/null -w '%{http_code}' --max-time 2 "http://127.0.0.1:${PORT}/" 2>/dev/null || echo "000")"
if [[ "$CODE" != "000" && -n "$CODE" ]]; then
  printf '\033[0;32m✓ HTTP OK (Status: %s) — http://127.0.0.1:%s\033[0m\n' "$CODE" "$PORT"
else
  printf '\033[0;31m✗ Port %s tidak merespons HTTP\033[0m\n' "$PORT"
fi

echo ""
echo "▸ Memeriksa koneksi database (${DB_CONNECTION:-pgsql})..."
if PGPASSWORD="$PG_PASS" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d "$PG_NAME" -c "SELECT 1;" >/dev/null 2>&1; then
  printf '\033[0;32m✓ Database PostgreSQL AKTIF di %s:%s/%s\033[0m\n' "$PG_HOST" "$PG_PORT" "$PG_NAME"
else
  printf '\033[0;31m✗ PostgreSQL TIDAK DAPAT DIAKSES di %s:%s/%s\033[0m\n' "$PG_HOST" "$PG_PORT" "$PG_NAME"
fi

if [[ -f "$LOG_FILE" ]]; then
  echo ""
  echo "▸ Log server (10 baris terakhir):"
  tail -n 10 "$LOG_FILE" 2>/dev/null || true
fi