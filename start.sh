#!/usr/bin/env bash
# =============================================================================
#  Money Record — Application Control Script (PostgreSQL Edition)
#  Usage: ./start.sh | ./stop.sh | ./restart.sh | ./status.sh
# =============================================================================
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

# Ensure PHP loads pdo_pgsql & pgsql extensions
export PHP_INI_SCAN_DIR="${APP_DIR}/config/php:${PHP_INI_SCAN_DIR:-}"

# Load .env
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
PGDATA_DIR="${APP_DIR}/storage/pgdata"

c_ok()   { printf '\033[0;32m%s\033[0m\n' "$*"; }
c_info() { printf '\033[0;36m%s\033[0m\n' "$*"; }
c_err()  { printf '\033[0;31m%s\033[0m\n' "$*" >&2; }
c_warn() { printf '\033[0;33m%s\033[0m\n' "$*"; }

find_pg_bin() {
  local bin="$1"
  if command -v "$bin" >/dev/null 2>&1; then
    command -v "$bin"
    return 0
  fi
  for d in /usr/lib/postgresql/*/bin /usr/local/pgsql/bin /usr/pgsql-*/bin; do
    if [[ -x "${d}/${bin}" ]]; then
      echo "${d}/${bin}"
      return 0
    fi
  done
  return 1
}

find_php_bin() {
  if [[ -x /www/server/php/84/bin/php ]]; then
    echo "/www/server/php/84/bin/php"
    return 0
  fi
  if command -v php >/dev/null 2>&1; then
    command -v php
    return 0
  fi
  c_err "PHP binary tidak ditemukan."
  exit 1
}

PHP_BIN="$(find_php_bin)"

is_server_running() {
  if [[ -f "$PID_FILE" ]]; then
    local pid
    pid="$(cat "$PID_FILE" 2>/dev/null || true)"
    if [[ -n "$pid" ]] && kill -0 "$pid" 2>/dev/null; then
      return 0
    fi
  fi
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

is_postgres_ready() {
  local pg_isready_bin
  pg_isready_bin="$(find_pg_bin pg_isready || true)"
  if [[ -n "$pg_isready_bin" ]]; then
    "$pg_isready_bin" -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" >/dev/null 2>&1 && return 0
  fi
  PGPASSWORD="$PG_PASS" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d postgres -c "SELECT 1;" >/dev/null 2>&1 && return 0
  return 1
}

start_postgres() {
  if is_postgres_ready; then
    c_ok "✓ PostgreSQL siap di ${PG_HOST}:${PG_PORT}."
    return 0
  fi

  c_info "▸ Menyiapkan instance PostgreSQL lokal di port ${PG_PORT}..."
  local initdb_bin pg_ctl_bin
  initdb_bin="$(find_pg_bin initdb || true)"
  pg_ctl_bin="$(find_pg_bin pg_ctl || true)"

  if [[ -z "$initdb_bin" || -z "$pg_ctl_bin" ]]; then
    c_err "Binary initdb / pg_ctl tidak ditemukan. Pastikan PostgreSQL client/server terinstal."
    exit 1
  fi

  if [[ ! -f "${PGDATA_DIR}/PG_VERSION" ]]; then
    c_info "▸ Inisialisasi cluster PostgreSQL di ${PGDATA_DIR}..."
    mkdir -p "$PGDATA_DIR"
    local pwfile
    pwfile="$(mktemp "${APP_DIR}/storage/pgpass.XXXXXX")"
    echo "$PG_PASS" > "$pwfile"
    "$initdb_bin" -D "$PGDATA_DIR" -U "$PG_USER" --pwfile="$pwfile" --auth=scram-sha-256 >/dev/null 2>&1
    rm -f "$pwfile"
    c_ok "✓ Cluster database berhasil diinisialisasi."
  fi

  c_info "▸ Menjalankan server PostgreSQL (port ${PG_PORT})..."
  "$pg_ctl_bin" -D "$PGDATA_DIR" -o "-p ${PG_PORT} -k ${PGDATA_DIR}" -l "${PGDATA_DIR}/postgres.log" start >/dev/null 2>&1 || true

  # Tunggu koneksi siap
  local tries=0
  while (( tries < 20 )); do
    if is_postgres_ready; then
      break
    fi
    sleep 1
    ((tries++))
  done

  if ! is_postgres_ready; then
    c_err "✗ Gagal memulai PostgreSQL. Periksa log di ${PGDATA_DIR}/postgres.log"
    cat "${PGDATA_DIR}/postgres.log" 2>/dev/null | tail -n 20 || true
    exit 1
  fi

  # Pastikan database ada
  local db_exists
  db_exists="$(PGPASSWORD="$PG_PASS" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d postgres -tAc "SELECT 1 FROM pg_database WHERE datname='${PG_NAME}'" 2>/dev/null || echo "0")"
  if [[ "$db_exists" != "1" ]]; then
    c_info "▸ Membuat database '${PG_NAME}'..."
    PGPASSWORD="$PG_PASS" psql -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d postgres -c "CREATE DATABASE \"${PG_NAME}\";" >/dev/null 2>&1
  fi

  c_ok "✓ PostgreSQL aktif dan database '${PG_NAME}' siap."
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

  # Stop local postgres jika berjalan dari storage/pgdata
  local pg_ctl_bin
  pg_ctl_bin="$(find_pg_bin pg_ctl || true)"
  if [[ -n "$pg_ctl_bin" && -f "${PGDATA_DIR}/postmaster.pid" ]]; then
    c_info "▸ Menghentikan instance PostgreSQL lokal..."
    "$pg_ctl_bin" -D "$PGDATA_DIR" stop -m fast >/dev/null 2>&1 || true
  fi

  sleep 1
  c_ok "✓ Seluruh service berhasil dihentikan."
}

setup_environment() {
  c_info "▸ Menyiapkan direktori & storage..."
  mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache config/php
  chmod -R 775 storage/framework storage/logs bootstrap/cache 2>/dev/null || true
  chmod 0700 "$PGDATA_DIR" 2>/dev/null || true

  # Ensure pgsql.ini exists in config/php
  if [[ ! -f config/php/pgsql.ini ]]; then
    printf 'extension=pdo_pgsql\nextension=pgsql\n' > config/php/pgsql.ini
  fi

  if [[ ! -f .env ]]; then
    c_info "▸ Membuat file .env dari .env.example..."
    cp .env.example .env
  fi

  # Start/verify PostgreSQL
  start_postgres

  if ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
    c_info "▸ Membuat APP_KEY..."
    "$PHP_BIN" artisan key:generate --force
  fi

  c_info "▸ Menjalankan migrasi database PostgreSQL..."
  "$PHP_BIN" artisan migrate --force --no-interaction

  c_info "▸ Membersihkan cache aplikasi..."
  "$PHP_BIN" artisan optimize:clear >/dev/null 2>&1 || true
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
    setsid "$PHP_BIN" -S 0.0.0.0:"${PORT}" -t "${APP_DIR}/public" "${APP_DIR}/server.php" </dev/null >> "$LOG_FILE" 2>&1 &
  else
    nohup "$PHP_BIN" -S 0.0.0.0:"${PORT}" -t "${APP_DIR}/public" "${APP_DIR}/server.php" </dev/null >> "$LOG_FILE" 2>&1 &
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
  c_ok "  Money Record (PostgreSQL) Aktif dan Siap Digunakan!"
  c_ok "=========================================================="
  c_ok "  URL Akses  : http://localhost:${PORT}"
  c_ok "  Host & Port: 0.0.0.0:${PORT} (PID: ${pid})"
  c_ok "  Database   : PostgreSQL 16 (${PG_HOST}:${PG_PORT}/${PG_NAME})"
  c_ok "  User DB    : ${PG_USER}"
  c_ok "----------------------------------------------------------"
  c_ok "  Akun Superadmin :"
  c_ok "  • Username : nafiurohman"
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
  exec "$PHP_BIN" -S 0.0.0.0:"${PORT}" -t "${APP_DIR}/public" "${APP_DIR}/server.php"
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