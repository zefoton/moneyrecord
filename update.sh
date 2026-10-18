#!/usr/bin/env bash
# =============================================================================
#  Money Record — Production Update Script
#  Usage: git pull && ./update.sh   (atau langsung ./update.sh)
# =============================================================================
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

c_ok()   { printf '\033[0;32m%s\033[0m\n' "$*"; }
c_info() { printf '\033[0;36m%s\033[0m\n' "$*"; }
c_err()  { printf '\033[0;31m%s\033[0m\n' "$*" >&2; }
c_warn() { printf '\033[0;33m%s\033[0m\n' "$*"; }

if [[ ! -f .env ]]; then
  c_warn "▸ File .env belum ditemukan, menjalankan ./start.sh untuk inisialisasi awal..."
  exec "${APP_DIR}/start.sh"
fi

set -a
source .env
set +a

PORT="${APP_PORT:-9797}"

c_info "=========================================================="
c_info "  Money Record — Memulai Proses Update Production"
c_info "=========================================================="

# 1. Tarik update terbaru dari Git jika repositori memiliki upstream
if [[ -d .git ]] && git rev-parse --abbrev-ref @{u} >/dev/null 2>&1; then
  c_info "▸ Menarik perubahan terbaru dari Git (git pull --ff-only)..."
  git pull --ff-only || c_warn "⚠ git pull dilewati (mungkin sudah ditarik manual atau ada perubahan lokal)."
fi

# 2. Backup database sebelum migrasi
c_info "▸ Membuat backup database sebelum update..."
./backup.sh || c_warn "⚠ Backup otomatis dilewati (pastikan container database aktif)."

# 3. Pastikan semua container berjalan (dan rebuild jika ada argumen --build)
if [[ "${1:-}" == "--build" ]]; then
  c_info "▸ Membangun ulang image PHP (--build)..."
  docker compose build php
fi
c_info "▸ Memastikan container Docker aktif..."
docker compose up -d

# 4. Pastikan direktori & permission sesuai untuk www-data (UID 82)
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
docker exec -i moneyrecord2_php sh -c "chown :82 /var/www/html/.env 2>/dev/null || true; chmod 640 /var/www/html/.env 2>/dev/null || true; chown -R 82:82 /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/backups 2>/dev/null || true"

# 5. Update dependency Composer
c_info "▸ Memperbarui dependency Composer..."
docker exec -i moneyrecord2_php composer install --optimize-autoloader --no-interaction

# 6. Jalankan migrasi database baru
c_info "▸ Menjalankan migrasi database..."
docker exec -i moneyrecord2_php php artisan migrate --force --no-interaction

# 7. Pastikan symlink storage
docker exec -i moneyrecord2_php php artisan storage:link --force >/dev/null 2>&1 || true

# 8. Bersihkan cache & restart worker + nginx (agar OPcache & fastcgi upstream IP segar)
c_info "▸ Menyegarkan cache aplikasi, queue worker, dan Nginx..."
docker exec -i moneyrecord2_php php artisan optimize:clear
docker exec -i moneyrecord2_php chown -R 82:82 /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true
docker exec -i moneyrecord2_php php artisan queue:restart >/dev/null 2>&1 || true
docker restart moneyrecord2_php moneyrecord2_queue moneyrecord2_scheduler moneyrecord2_nginx >/dev/null 2>&1

# 9. Verifikasi HTTP
c_info "▸ Memverifikasi kesehatan HTTP di port ${PORT}..."
tries=0
while (( tries < 30 )); do
  code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 2 "http://127.0.0.1:${PORT}/" 2>/dev/null || true)"
  if [[ "$code" =~ ^[23] ]]; then
    echo ""
    c_ok "=========================================================="
    c_ok "  ✓ Update Money Record Selesai! (HTTP ${code})"
    c_ok "=========================================================="
    docker ps --filter "name=moneyrecord2_" --format "table {{.Names}}\t{{.Status}}\t{{.Ports}}"
    exit 0
  fi
  sleep 1
  tries=$((tries + 1))
done

c_err "✗ Update selesai tetapi HTTP belum merespons dalam 30 detik. Cek ./status.sh"
exit 1
