#!/usr/bin/env bash
# =============================================================================
#  Money Record — Application Control Script (Docker + PostgreSQL)
#  Usage: ./start.sh | ./stop.sh | ./restart.sh | ./status.sh
# =============================================================================
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

PORT="9797"

c_ok()   { printf '\033[0;32m%s\033[0m\n' "$*"; }
c_info() { printf '\033[0;36m%s\033[0m\n' "$*"; }
c_err()  { printf '\033[0;31m%s\033[0m\n' "$*" >&2; }
c_warn() { printf '\033[0;33m%s\033[0m\n' "$*"; }

is_container_healthy() {
  local name="$1"
  local status
  status="$(docker inspect --format='{{json .State.Health.Status}}' "$name" 2>/dev/null || echo '"unknown"')"
  [[ "$status" == '"healthy"' ]]
}

is_container_running() {
  local name="$1"
  docker ps --format '{{.Names}}' | grep -q "^${name}$"
}

wait_for_postgres() {
  c_info "▸ Menunggu PostgreSQL (moneyrecord2_postgres) siap..."
  local tries=0
  while (( tries < 30 )); do
    if docker exec -i moneyrecord2_postgres pg_isready -U moneyrecord_usr -d moneyrecord >/dev/null 2>&1; then
      c_ok "✓ PostgreSQL siap digunakan."
      return 0
    fi
    sleep 1
    ((tries++))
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
    ((tries++))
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

start_all() {
  c_info "▸ Memulai service Money Record dengan Docker Compose..."
  cleanup_conflicts

  # Jalankan seluruh container via docker compose
  docker compose up -d

  # Pastikan permission direktori backups dan storage untuk www-data (UID 82)
  mkdir -p backups storage bootstrap/cache
  chown -R 82:82 backups storage bootstrap/cache 2>/dev/null || true
  chmod -R 777 backups 2>/dev/null || true
  chmod -R 775 storage bootstrap/cache 2>/dev/null || true

  # Tunggu postgresql
  wait_for_postgres

  # Pastikan database testing exists
  docker exec -i -e PGPASSWORD=MrSecure_PgPass_2026! moneyrecord2_postgres psql -U moneyrecord_usr -d postgres -tc "SELECT 1 FROM pg_database WHERE datname='moneyrecord_test'" 2>/dev/null | grep -q 1 || \
  docker exec -i -e PGPASSWORD=MrSecure_PgPass_2026! moneyrecord2_postgres psql -U moneyrecord_usr -d postgres -c "CREATE DATABASE moneyrecord_test;" >/dev/null 2>&1 || true

  # Jalankan migrasi di container PHP
  c_info "▸ Menjalankan migrasi database PostgreSQL..."
  docker exec -i moneyrecord2_php php artisan migrate --force --no-interaction

  # Cek apakah data kosong; jika ya, import dari moneyrecord (2).sql
  local user_count
  user_count="$(docker exec -i -e PGPASSWORD=MrSecure_PgPass_2026! moneyrecord2_postgres psql -U moneyrecord_usr -d moneyrecord -tAc "SELECT count(*) FROM users;" 2>/dev/null || echo "0")"
  if [[ "$user_count" -le 1 ]]; then
    c_info "▸ Database belum memiliki data transaksi. Mengimpor data dari moneyrecord (2).sql..."
    ./scripts/import_real_data.py || true
  fi

  # Bersihkan cache
  c_info "▸ Membersihkan cache Laravel..."
  docker exec -i moneyrecord2_php php artisan optimize:clear >/dev/null 2>&1 || true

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
  c_ok "  URL Akses  : http://localhost:${PORT}"
  c_ok "  Database   : PostgreSQL 16 (moneyrecord2_postgres:5432)"
  c_ok "  Prefix     : Semua container berawalan 'moneyrecord2_'"
  c_ok "----------------------------------------------------------"
  c_info "  Status Container:"
  docker ps --filter "name=moneyrecord2_" --format "table {{.Names}}\t{{.Status}}\t{{.Ports}}"
  echo ""
  c_ok "  Akun Superadmin :"
  c_ok "  • Username : nafiurohman"
  c_ok "=========================================================="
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