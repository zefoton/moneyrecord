#!/usr/bin/env bash
# Restore backups/<file>.sql or <file>.sqlite into the database.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

if [[ -f .env ]]; then
    set -a; source .env; set +a
fi

DB_CONN="${DB_CONNECTION:-sqlite}"

FILE="${1:-}"
if [ -z "$FILE" ] || [ ! -f "$FILE" ]; then
    echo "Usage: ./restore.sh <path-to-dump.sql|.sqlite>" >&2
    echo "Available:" >&2
    ls -1t backups/*.sql backups/*.sqlite 2>/dev/null | head -5 >&2
    exit 1
fi

echo "▸ Restoring $FILE (${DB_CONN})…"

if [[ "$DB_CONN" == "sqlite" ]]; then
    SQLITE_PATH="${DB_DATABASE:-database/database.sqlite}"
    if [[ ! -f "$SQLITE_PATH" ]]; then
        SQLITE_PATH="database/database.sqlite"
    fi
    if [[ "$FILE" == *.sqlite ]]; then
        cp "$FILE" "$SQLITE_PATH"
    elif command -v sqlite3 >/dev/null 2>&1; then
        rm -f "$SQLITE_PATH"
        sqlite3 "$SQLITE_PATH" < "$FILE"
    else
        echo "✗ sqlite3 binary not found." >&2
        exit 1
    fi
elif docker compose version >/dev/null 2>&1 && docker compose ps --status running 2>/dev/null | grep -q mysql; then
    docker compose exec -T mysql sh -c \
        'mariadb -uroot -p"$MYSQL_ROOT_PASSWORD" moneyrecord' < "$FILE"
elif command -v mysql >/dev/null 2>&1; then
    mysql -u"${DB_USERNAME:-root}" -p"${DB_PASSWORD:-}" "${DB_DATABASE:-moneyrecord}" < "$FILE"
else
    echo "✗ Database client tool not found." >&2
    exit 1
fi

echo "✓ Restored."
