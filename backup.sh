#!/usr/bin/env bash
# Dump the live database to backups/ with a timestamped filename.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

if [[ -f .env ]]; then
    set -a; source .env; set +a
fi

DB_CONN="${DB_CONNECTION:-sqlite}"
mkdir -p backups
STAMP="$(date +%Y%m%d_%H%M%S)"
OUT="backups/moneyrecord_${STAMP}.sql"

echo "▸ Dumping database (${DB_CONN})…"

if [[ "$DB_CONN" == "sqlite" ]]; then
    SQLITE_PATH="${DB_DATABASE:-database/database.sqlite}"
    if [[ ! -f "$SQLITE_PATH" ]]; then
        SQLITE_PATH="database/database.sqlite"
    fi
    if command -v sqlite3 >/dev/null 2>&1; then
        sqlite3 "$SQLITE_PATH" .dump > "$OUT"
    else
        echo "✗ sqlite3 binary not found." >&2
        exit 1
    fi
    # Also keep raw sqlite copy
    cp "$SQLITE_PATH" "backups/moneyrecord_${STAMP}.sqlite"
elif docker compose version >/dev/null 2>&1 && docker compose ps --status running 2>/dev/null | grep -q mysql; then
    docker compose exec -T mysql sh -c \
        'mariadb-dump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction \
         --routines --events moneyrecord' > "$OUT"
elif command -v mariadb-dump >/dev/null 2>&1; then
    mariadb-dump -u"${DB_USERNAME:-root}" -p"${DB_PASSWORD:-}" --single-transaction --routines --events "${DB_DATABASE:-moneyrecord}" > "$OUT"
elif command -v mysqldump >/dev/null 2>&1; then
    mysqldump -u"${DB_USERNAME:-root}" -p"${DB_PASSWORD:-}" --single-transaction --routines --events "${DB_DATABASE:-moneyrecord}" > "$OUT"
else
    echo "✗ Database dump tool not found." >&2
    exit 1
fi

if ! grep -q 'INSERT INTO' "$OUT" && ! grep -q 'CREATE TABLE' "$OUT"; then
    echo "✗ Dump contains no data/schema — treating as failure." >&2
    rm -f "$OUT"
    exit 1
fi

echo "✓ $OUT ($(du -h "$OUT" | cut -f1))"
