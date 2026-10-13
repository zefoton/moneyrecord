#!/usr/bin/env bash
# Dump the live database to backups/ with a timestamped filename.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

if [[ -f .env ]]; then
    set -a; source .env; set +a
fi

DB_CONN="${DB_CONNECTION:-pgsql}"
mkdir -p backups
STAMP="$(date +%Y%m%d_%H%M%S)"
OUT="backups/moneyrecord_${STAMP}.sql"
OUT_GZ="${OUT}.gz"

echo "▸ Dumping database (${DB_CONN})…"

if [[ "$DB_CONN" == "pgsql" ]]; then
    PG_HOST="${DB_HOST:-127.0.0.1}"
    PG_PORT="${DB_PORT:-5433}"
    PG_USER="${DB_USERNAME:-moneyrecord_usr}"
    PG_PASS="${DB_PASSWORD:-MrSecure_PgPass_2026!}"
    PG_NAME="${DB_DATABASE:-moneyrecord}"

    if command -v pg_dump >/dev/null 2>&1; then
        PGPASSWORD="$PG_PASS" pg_dump -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d "$PG_NAME" -F p > "$OUT"
    elif [[ -x /usr/lib/postgresql/16/bin/pg_dump ]]; then
        PGPASSWORD="$PG_PASS" /usr/lib/postgresql/16/bin/pg_dump -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d "$PG_NAME" -F p > "$OUT"
    else
        export PHP_INI_SCAN_DIR="${APP_DIR}/config/php:${PHP_INI_SCAN_DIR:-}"
        php artisan backup:run >/dev/null 2>&1
        echo "✓ Backup generated via artisan backup:run"
        exit 0
    fi
elif [[ "$DB_CONN" == "sqlite" ]]; then
    SQLITE_PATH="${DB_DATABASE:-database/database.sqlite}"
    sqlite3 "$SQLITE_PATH" .dump > "$OUT"
fi

if [[ -f "$OUT" ]]; then
    gzip -c "$OUT" > "$OUT_GZ"
    rm -f "$OUT"
    echo "✓ $OUT_GZ ($(du -h "$OUT_GZ" | cut -f1))"
else
    echo "✗ Backup failed." >&2
    exit 1
fi
