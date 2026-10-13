#!/usr/bin/env bash
# =============================================================================
#  Money Record — Application Control Script
#  Usage: ./start.sh | ./stop.sh | ./restart.sh | ./status.sh
# =============================================================================
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

# Load .env
if [[ -f .env ]]; then
  set -a; source .env; set +a
fi

PORT="${APP_PORT:-9797}"
PID_FILE="${APP_DIR}/storage/logs/server.pid"
LOG_FILE="${APP_DIR}/storage/logs/server.log"

c_ok()   { printf '\033[0;32m%s\033[0m\n' "$*"; }
c_info() { printf '\033[0;36m%s\033[0m\n' "$*"; }
c_err()  { printf '\033[0;31m%s\033[0m\n' "$*" >&2; }
c_warn() { printf '\033[0;33m%s\033[0m\n' "$*"; }

is_server_running() {
  if [[ -f "$PID_FILE" ]]; then
    local pid
    pid="$(cat "$PID_FILE" 2>/dev/null || true)"
    if [[ -n "$pid" ]] && kill -0 "$pid" 2>/dev/null; then
      return 0
    fi
  fi
  # Fallback: check if port is already listened by php
  if command -v fuser >/dev/null 2>&1; then
    if fuser "${PORT}/tcp" >/dev/null 2>&1; then
      return 0
    fi
  elif command -v lsof >/dev/null 2>&1; then
    if lsof -i ":${PORT}" -sTCP:LISTEN >/dev/null 2>&1; then
      return 0
    fi
  fi
  return 1
}

wait_for_http() {
  local tries=0
  while (( tries < 30 )); do
    local code
    code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 2 "http://127.0.0.1:${PORT}/" 2>/dev/null || echo "000")"
    if [[ "$code" != "000" && -n "$code" ]]; then
      return 0
    fi
    sleep 1
    ((tries++))
  done
  return 1
}

stop_server() {
  c_info "▸ Menghentikan service Money Record..."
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
  if command -v fuser >/dev/null 2>&1; then
    fuser -k "${PORT}/tcp" 2>/dev/null || true
  fi
  sleep 1
  c_ok "✓ Server berhasil dihentikan."
}

setup_environment() {
  c_info "▸ Menyiapkan direktori & storage..."
  mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache database
  chmod -R 775 storage bootstrap/cache 2>/dev/null || true

  if [[ ! -f .env ]]; then
    c_info "▸ Membuat file .env dari .env.example..."
    cp .env.example .env
    sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' .env || true
  fi
  touch database/database.sqlite

  if ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
    c_info "▸ Membuat APP_KEY..."
    php artisan key:generate --force
  fi

  c_info "▸ Menjalankan migrasi database..."
  php artisan migrate --force --no-interaction

  # Seed dummy / initial accounts if empty
  local user_count
  user_count="$(php artisan tinker --execute='echo \App\Models\User::count();' 2>/dev/null | tr -d '[:space:]' || echo "0")"
  if [[ "$user_count" == "0" ]]; then
    c_info "▸ Mengisi data awal (DummyDataSeeder)..."
    php artisan db:seed --class=DummyDataSeeder --force --no-interaction || php artisan db:seed --force --no-interaction || true
  fi

  c_info "▸ Membersihkan cache aplikasi..."
  php artisan optimize:clear >/dev/null 2>&1 || true
}

start_server() {
  if is_server_running; then
    c_warn "▸ Server sudah berjalan di port ${PORT}."
    print_info
    return 0
  fi

  setup_environment

  c_info "▸ Menjalankan server HTTP di 0.0.0.0:${PORT}..."
  if command -v setsid >/dev/null 2>&1; then
    setsid php -S 0.0.0.0:"${PORT}" -t "${APP_DIR}/public" "${APP_DIR}/server.php" </dev/null >> "$LOG_FILE" 2>&1 &
  else
    nohup php -S 0.0.0.0:"${PORT}" -t "${APP_DIR}/public" "${APP_DIR}/server.php" </dev/null >> "$LOG_FILE" 2>&1 &
  fi
  local s_pid=$!
  echo "$s_pid" > "$PID_FILE"

  if wait_for_http; then
    print_info
  else
    c_err "✗ Service belum merespons dalam 30 detik. Periksa log:"
    tail -n 40 "$LOG_FILE" 2>/dev/null || true
    exit 1
  fi
}

print_info() {
  local pid="-"
  [[ -f "$PID_FILE" ]] && pid="$(cat "$PID_FILE" 2>/dev/null || echo '-')"
  c_ok "=========================================================="
  c_ok "  Money Record Aktif dan Siap Digunakan!"
  c_ok "=========================================================="
  c_ok "  URL Akses  : http://localhost:${PORT}"
  c_ok "  Host & Port: 0.0.0.0:${PORT} (PID: ${pid})"
  c_ok "----------------------------------------------------------"
  c_ok "  Akun Superadmin :"
  c_ok "  • Email    : admin@example.com"
  c_ok "  • Password : admin12345"
  c_ok "----------------------------------------------------------"
  c_ok "  Akun User (Kolaborator) :"
  c_ok "  • Email    : test@example.com"
  c_ok "  • Password : password"
  c_ok "=========================================================="
  c_info "  Log server : tail -f storage/logs/server.log"
  c_info "  Hentikan   : ./stop.sh"
  c_info "  Restart    : ./restart.sh"
  c_info "  Status     : ./status.sh"
  c_ok "=========================================================="
}

run_foreground() {
  stop_server 2>/dev/null || true
  setup_environment
  c_info "▸ Menjalankan server di foreground (Ctrl+C untuk berhenti)..."
  print_info
  exec php -S 0.0.0.0:"${PORT}" -t "${APP_DIR}/public" "${APP_DIR}/server.php"
}

case "${1:-start}" in
  up|start)
    start_server
    ;;

  down|stop)
    stop_server
    ;;

  restart)
    stop_server
    start_server
    ;;

  run|serve)
    run_foreground
    ;;

  status)
    exec "${APP_DIR}/status.sh"
    ;;

  *)
    c_err "Penggunaan: $0 {start|stop|restart|status|serve}"
    exit 1
    ;;
esac