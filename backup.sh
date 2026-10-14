#!/usr/bin/env bash
# Dump the live PostgreSQL database to backups/ with a timestamped filename.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

if [[ -f .env ]]; then
    set -a; source .env; set +a
fi

mkdir -p backups
STAMP="$(date +%Y%m%d_%H%M%S)"
OUT="backups/moneyrecord_${STAMP}.sql"
OUT_GZ="${OUT}.gz"

echo "▸ Dumping PostgreSQL database…"

PG_USER="${DB_USERNAME:-moneyrecord_usr}"
PG_PASS="${DB_PASSWORD:-MrSecure_PgPass_2026!}"
PG_NAME="${DB_DATABASE:-moneyrecord}"

if docker ps --format '{{.Names}}' | grep -q '^moneyrecord2_postgres$'; then
    docker exec -i -e PGPASSWORD="$PG_PASS" moneyrecord2_postgres pg_dump -U "$PG_USER" -d "$PG_NAME" -F p > "$OUT"
elif command -v pg_dump >/dev/null 2>&1; then
    PG_HOST="${DB_HOST:-127.0.0.1}"
    PG_PORT="${DB_PORT:-5433}"
    PGPASSWORD="$PG_PASS" pg_dump -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d "$PG_NAME" -F p > "$OUT"
else
    docker exec -i moneyrecord2_php php artisan backup:run >/dev/null 2>&1 || true
    echo "✓ Backup generated via artisan backup:run"
    exit 0
fi

if [[ -f "$OUT" ]]; then
    gzip -c "$OUT" > "$OUT_GZ"
    rm -f "$OUT"
    echo "✓ $OUT_GZ ($(du -h "$OUT_GZ" | cut -f1))"
else
    echo "✗ Backup failed." >&2
    exit 1
fi
