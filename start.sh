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
    if curl -s -f -o /dev/null --max-time 3 "$url"; then
      return 0
    fi
    sleep 1; ((tries++))
  done
  return 1
}

PID_FILE="${APP_DIR}/storage/logs/server.pid"
LOG_FILE="${APP_DIR}/storage/logs/server.log"

has_docker() {
  docker compose version >/dev/null 2>&1
}

stop_local() {
  if [[ -f "$PID_FILE" ]]; then
    local pid
    pid="$(cat "$PID_FILE" 2>/dev/null || true)"
    if [[ -n "$pid" ]] && kill -0 "$pid" 2>/dev/null; then
      kill "$pid" 2>/dev/null || true
      sleep 1
    fi
    rm -f "$PID_FILE"
  fi
  pkill -f "php -S 0.0.0.0:${PORT}" 2>/dev/null || true
  pkill -f "php -S 127.0.0.1:${PORT}" 2>/dev/null || true
  pkill -f "artisan serve.*${PORT}" 2>/dev/null || true
}

start_local() {
  c_info "▸ Menyiapkan environment lokal Money Record (port ${PORT})..."
  mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache database
  if [[ ! -f .env ]]; then
    cp .env.example .env
    sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' .env || true
  fi
  touch database/database.sqlite

  if [[ ! -f vendor/autoload.php ]]; then
    c_info "▸ Menginstal dependensi Composer..."
    composer install --no-interaction --prefer-dist --ignore-platform-reqs
  fi

  if ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
    c_info "▸ Membuat APP_KEY..."
    php artisan key:generate --force
  fi

  c_info "▸ Menjalankan migrasi database..."
  php artisan migrate --force --no-interaction

  # Seed demo/admin accounts if database is freshly created
  local user_count
  user_count="$(php artisan tinker --execute='echo \App\Models\User::count();' 2>/dev/null | tr -d '[:space:]' || echo "0")"
  if [[ "$user_count" == "0" ]]; then
    c_info "▸ Mengisi data awal (seeder)..."
    php artisan db:seed --force --no-interaction || true
  fi

  c_info "▸ Membersihkan cache..."
  php artisan optimize:clear >/dev/null 2>&1 || true

  stop_local
  c_info "▸ Menjalankan server HTTP di 0.0.0.0:${PORT}..."
  nohup php -S 0.0.0.0:"${PORT}" -t "${APP_DIR}/public" "${APP_DIR}/server.php" > "$LOG_FILE" 2>&1 &
  local s_pid=$!
  disown "$s_pid" 2>/dev/null || true
  echo "$s_pid" > "$PID_FILE"

  if wait_for_http; then
    c_ok "──────────────────────────────────────────"
    c_ok " Money Record aktif di: http://127.0.0.1:${PORT}"
    c_ok "──────────────────────────────────────────"
  else
    c_err "✗ Service belum merespons. Periksa log:"
    tail -n 50 "$LOG_FILE" || true
    exit 1
  fi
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
    if has_docker; then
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
    else
      start_local
    fi
    ;;

  down|stop)
    if has_docker; then
      c_warn "▸ Menghentikan container..."
      $COMPOSE down
      c_ok "✓ Semua container stopped."
    else
      c_warn "▸ Menghentikan server lokal..."
      stop_local
      c_ok "✓ Server lokal dihentikan."
    fi
    ;;

  restart)
    if has_docker; then
      c_info "▸ Restart..."
      $COMPOSE restart
      c_ok "✓ Restarted."
    else
      stop_local
      start_local
    fi
    ;;

  rebuild)
    if has_docker; then
      c_info "▸ Rebuild image & recreate container..."
      $COMPOSE up -d --build --force-recreate
      wait_for_http && { migrate || true; c_ok "✓ Rebuild selesai."; } || c_warn "HTTP belum siap."
    else
      stop_local
      start_local
    fi
    ;;

  run|serve)
    stop_local
    c_info "▸ Menjalankan server Money Record di 0.0.0.0:${PORT}..."
    exec php -S 0.0.0.0:"${PORT}" -t "${APP_DIR}/public" "${APP_DIR}/server.php"
    ;;

  *)
    c_err "Usage: $0 {start|stop|restart|rebuild|serve}"
    exit 1
    ;;
esac