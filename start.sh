#!/usr/bin/env bash
# =============================================================================
#  Money Record — Docker control script
#  Usage: ./start.sh | ./stop.sh | ./restart.sh | ./status.sh | ./logs.sh
# =============================================================================
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

# Load .env so DB password stays in one place
if [[ -f .env ]]; then
  set -a; source .env; set +a
fi

DB_PASSWORD="${DB_PASSWORD:-b7nHwsXPdsDsYmcX}"
MYSQL_ROOT_PASSWORD="${DB_PASSWORD}"
PORT="${APP_PORT:-9797}"
COMPOSE="docker compose -f ${APP_DIR}/docker-compose.yml"

c_ok()   { printf '\033[0;32m%s\033[0m\n' "$*"; }
c_info() { printf '\033[0;36m%s\033[0m\n' "$*"; }
c_err()  { printf '\033[0;31m%s\033[0m\n' "$*" >&2; }
c_warn() { printf '\033[0;33m%s\033[0m\n' "$*"; }

wait_for_http() {
  local url="http://127.0.0.1:${PORT}/" tries=0
  while (( tries < 60 )); do
    if curl -fsS -o /dev/null --max-time 3 "$url"; then
      return 0
    fi
    sleep 2; ((tries++))
  done
  return 1
}

migrate() {
  c_info "▸ Menjalankan migrasi database..."
  $COMPOSE exec -T php php artisan migrate --force --no-interaction || {
    c_err "Migrasi gagal."; return 1; }
  c_info "▸ Membersihkan cache..."
  $COMPOSE exec -T php php artisan config:clear >/dev/null 2>&1 || true
  $COMPOSE exec -T php php artisan cache:clear  >/dev/null 2>&1 || true
  $COMPOSE exec -T php php artisan view:clear   >/dev/null 2>&1 || true
  $COMPOSE exec -T php php artisan route:clear  >/dev/null 2>&1 || true
}

case "${1:-start}" in
  up|start)
    c_info "▸ Menyalakan container Money Record..."
    $COMPOSE up -d --build
    c_ok "✓ Container berjalan. Menunggu service HTTP..."
    if wait_for_http; then
      migrate || c_warn "Migrasi dilewati (mungkin sudah jalankan)."
      c_ok "──────────────────────────────────────────"
      c_ok " Money Record aktif di: http://127.0.0.1:${PORT}"
      c_ok "──────────────────────────────────────────"
    else
      c_err "✗ Service belum merespons. Periksa log:"
      $COMPOSE logs --tail=50 nginx php
      exit 1
    fi
    ;;

  down|stop)
    c_warn "▸ Menghentikan container..."
    $COMPOSE down
    c_ok "✓ Semua container stopped."
    ;;

  restart)
    c_info "▸ Restart..."
    $COMPOSE restart
    c_ok "✓ Restarted."
    ;;

  rebuild)
    c_info "▸ Rebuild image & recreate container..."
    $COMPOSE up -d --build --force-recreate
    wait_for_http && { migrate || true; c_ok "✓ Rebuild selesai."; } || c_warn "HTTP belum siap."
    ;;

  *)
    c_err "Usage: $0 {start|stop|restart|rebuild}"
    exit 1
    ;;
esac