#!/usr/bin/env bash
# =============================================================================
#  Money Record — Application Control Script (Docker + PostgreSQL)
#  Usage: ./start.sh | ./stop.sh | ./restart.sh | ./update.sh | ./status.sh
# =============================================================================
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

PORT="9797"

c_ok()   { printf '\033[0;32m%s\033[0m\n' "$*"; }
c_info() { printf '\033[0;36m%s\033[0m\n' "$*"; }
c_err()  { printf '\033[0;31m%s\033[0m\n' "$*" >&2; }
c_warn() { printf '\033[0;33m%s\033[0m\n' "$*"; }

bootstrap_env() {
  if [[ ! -f .env ]]; then
    c_info "▸ File .env belum ada, menyalin dari .env.example..."
    cp .env.example .env
  fi

  chown :82 .env 2>/dev/null || true
  chmod 640 .env 2>/dev/null || true
  if [[ -f "moneyrecord (2).sql" ]]; then
    chmod 600 "moneyrecord (2).sql" 2>/dev/null || true
  fi

  # Pastikan DB_PASSWORD terisi di .env (auto-generate jika kosong pada fresh clone)
  if grep -qE '^DB_PASSWORD=[[:space:]]*$' .env; then
    local gen_pass
    gen_pass="$(head -c 32 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 24)"
    sed -i "s/^DB_PASSWORD=.*/DB_PASSWORD=${gen_pass}/" .env
  fi

  # Pastikan APP_ENCRYPTION_KEY terisi di .env
  if grep -qE '^APP_ENCRYPTION_KEY=[[:space:]]*$' .env; then
    local enc_key
    enc_key="base64:$(head -c 32 /dev/urandom | base64 | tr -d '\n')"
    sed -i "s|^APP_ENCRYPTION_KEY=.*|APP_ENCRYPTION_KEY=${enc_key}|" .env
  fi

  set -a
  source .env
  set +a

  PG_USER="${DB_USERNAME:-moneyrecord_usr}"
  PG_PASS="${DB_PASSWORD:-}"
  PG_NAME="${DB_DATABASE:-moneyrecord}"
  PORT="${APP_PORT:-9797}"
}

is_container_running() {
  local name="$1"
  docker ps --format '{{.Names}}' | grep -q "^${name}$"
}

wait_for_postgres() {
  c_info "▸ Menunggu PostgreSQL (moneyrecord2_postgres) siap..."
  local tries=0
  while (( tries < 30 )); do
    if docker exec -i moneyrecord2_postgres pg_isready -U "$PG_USER" -d "$PG_NAME" >/dev/null 2>&1; then
      c_ok "✓ PostgreSQL siap digunakan."
      return 0
    fi
    sleep 1
    tries=$((tries + 1))
  done
  c_err "✗ Timeout menunggu PostgreSQL."
  return 1
}

wait_for_http() {
  c_info "▸ Memeriksa respon HTTP di port ${PORT}..."
  local tries=0
  while (( tries < 30 )); do
    local code
    code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 2 "http://127.0.0.1:${PORT}/" 2>/dev/null || true)"
    if [[ "$code" =~ ^[23] ]]; then
      c_ok "✓ Server merespons dengan HTTP ${code}."
      return 0
    fi
    sleep 1
    tries=$((tries + 1))
  done
  c_err "✗ Gagal menghubungi server di port ${PORT} (terakhir: ${code:-tidak ada respon})."
  return 1
}

cleanup_conflicts() {
  # Matikan proses native jika ada yang menempati port 9797
  pkill -f "php -S.*:${PORT}" 2>/dev/null || true
  pkill -f "artisan serve.*${PORT}" 2>/dev/null || true

  # Hentikan container lama dari moneyrecord versi 1 jika ada
  local old_containers=("moneyrecord-nginx-1" "moneyrecord-php-1" "moneyrecord-queue-1" "moneyrecord-scheduler-1" "moneyrecord-mysql-1")
  for oc in "${old_containers[@]}"; do
    if docker ps --format '{{.Names}}' | grep -q "^${oc}$"; then
      c_info "▸ Menghentikan container versi lama: ${oc}..."
      docker stop "$oc" >/dev/null 2>&1 || true
    fi
  done
}

ensure_directories() {
  mkdir -p backups \
           storage/app/public \
           storage/app/private \
           storage/framework/cache/data \
           storage/framework/sessions \
           storage/framework/views \
           storage/logs \
           bootstrap/cache
  chown -R 82:82 backups storage bootstrap/cache 2>/dev/null || true
  chmod -R 775 backups storage bootstrap/cache 2>/dev/null || true
}

start_all() {
  bootstrap_env
  c_info "▸ Memulai service Money Record dengan Docker Compose..."
  cleanup_conflicts
  ensure_directories

  # Jika image moneyrecord-php:12 belum ada (clone baru), build dulu sebelum up
  if ! docker image inspect moneyrecord-php:12 >/dev/null 2>&1; then
    c_info "▸ Image moneyrecord-php:12 belum ada, melakukan build pertama kali..."
    docker compose build php
  fi

  # Jalankan seluruh container via docker compose
  docker compose up -d

  # Pastikan permission .env (0640 root:www-data) dan direktori writable oleh www-data (82)
  docker exec -i moneyrecord2_php sh -c "chown :82 /var/www/html/.env 2>/dev/null || true; chmod 640 /var/www/html/.env 2>/dev/null || true; chown -R 82:82 /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/backups 2>/dev/null || true"

  # Jika folder vendor belum ada di host (clone baru), install dependency Composer
  if [[ ! -f vendor/autoload.php ]]; then
    c_info "▸ Menginstal dependency Composer (vendor/)..."
    docker exec -i moneyrecord2_php composer install --optimize-autoloader --no-interaction
    docker exec -i moneyrecord2_php chown -R 82:82 /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true
  fi

  # Pastikan APP_KEY sudah ter-generate di .env
  if grep -qE '^APP_KEY=[[:space:]]*$' .env; then
    c_info "▸ Meng-generate APP_KEY aplikasi..."
    docker exec -i moneyrecord2_php php artisan key:generate --force --no-interaction
  fi

  # Tunggu postgresql
  wait_for_postgres

  # Pastikan database testing exists & perketat privilege schema public
  docker exec -i -e PGPASSWORD="$PG_PASS" moneyrecord2_postgres psql -U "$PG_USER" -d postgres -tc "SELECT 1 FROM pg_database WHERE datname='moneyrecord_test'" 2>/dev/null | grep -q 1 || \
  docker exec -i -e PGPASSWORD="$PG_PASS" moneyrecord2_postgres psql -U "$PG_USER" -d postgres -c "CREATE DATABASE moneyrecord_test;" >/dev/null 2>&1 || true
  docker exec -i -e PGPASSWORD="$PG_PASS" moneyrecord2_postgres psql -U "$PG_USER" -d "$PG_NAME" -c "REVOKE CREATE ON SCHEMA public FROM PUBLIC; GRANT ALL ON SCHEMA public TO ${PG_USER};" >/dev/null 2>&1 || true

  # Jalankan migrasi di container PHP
  c_info "▸ Menjalankan migrasi database PostgreSQL..."
  docker exec -i moneyrecord2_php php artisan migrate --force --no-interaction

  # Pastikan symlink storage aktif
  docker exec -i moneyrecord2_php php artisan storage:link --force >/dev/null 2>&1 || true

  # Cek apakah data kosong; jika ya dan dump tersedia, import dari moneyrecord (2).sql
  local user_count
  user_count="$(docker exec -i -e PGPASSWORD="$PG_PASS" moneyrecord2_postgres psql -U "$PG_USER" -d "$PG_NAME" -tAc "SELECT count(*) FROM users;" 2>/dev/null || echo "0")"
  if [[ "${user_count:-0}" -le 1 && -f "moneyrecord (2).sql" ]]; then
    c_info "▸ Database belum memiliki data transaksi. Mengimpor data awal..."
    ./scripts/import_real_data.py || true
  fi

  # Bersihkan cache dan pastikan worker serta nginx segar
  c_info "▸ Menyegarkan cache Laravel & worker..."
  docker exec -i moneyrecord2_php php artisan optimize:clear >/dev/null 2>&1 || true
  docker exec -i moneyrecord2_php chown -R 82:82 /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true
  docker restart moneyrecord2_queue moneyrecord2_scheduler moneyrecord2_nginx >/dev/null 2>&1 || true

  if wait_for_http; then
    print_status
  else
    c_err "✗ Service belum merespons dalam 30 detik. Log nginx:"
    docker logs --tail 20 moneyrecord2_nginx 2>/dev/null || true
    c_err "Log PHP:"
    docker logs --tail 20 moneyrecord2_php 2>/dev/null || true
    exit 1
  fi
}

stop_all() {
  c_info "▸ Menghentikan seluruh container Money Record..."
  docker compose down
  c_ok "✓ Seluruh container berhasil dihentikan."
}

restart_all() {
  stop_all
  start_all
}

print_status() {
  echo ""
  c_ok "=========================================================="
  c_ok "  Money Record (Docker + PostgreSQL) Aktif!"
  c_ok "=========================================================="
  c_ok "  URL Akses  : http://127.0.0.1:${PORT}"
  c_ok "  Database   : PostgreSQL 16 (127.0.0.1:5433 -> 5432)"
  c_ok "  Prefix     : Semua container berawalan 'moneyrecord2_'"
  c_ok "----------------------------------------------------------"
  c_info "  Status Container:"
  docker ps --filter "name=moneyrecord2_" --format "table {{.Names}}\t{{.Status}}\t{{.Ports}}"
  echo ""
  c_ok "  Akun Superadmin :"
  c_ok "  • Username : nafiurohman"
  c_ok "=========================================================="
  c_info "  Update     : ./update.sh"
  c_info "  Hentikan   : ./stop.sh"
  c_info "  Restart    : ./restart.sh"
  c_info "  Status     : ./status.sh"
  c_ok "=========================================================="
}

case "${1:-start}" in
  up|start)
    start_all
    ;;

  down|stop)
    stop_all
    ;;

  restart)
    restart_all
    ;;

  status)
    ./status.sh
    ;;

  *)
    c_err "Penggunaan: $0 {start|stop|restart|status}"
    exit 1
    ;;
esac