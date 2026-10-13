#!/usr/bin/env bash
# Restore backups/<file>.sql or <file>.sql.gz into PostgreSQL database.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

if [[ -f .env ]]; then
    set -a; source .env; set +a
fi

DB_CONN="${DB_CONNECTION:-pgsql}"

FILE="${1:-}"
if [ -z "$FILE" ] || [ ! -f "$FILE" ]; then
    echo "Usage: ./restore.sh <path-to-dump.sql|.sql.gz>" >&2
    echo "Available:" >&2
    ls -1t backups/*.sql* 2>/dev/null | head -5 >&2
    exit 1
fi

echo "▸ Restoring $FILE (${DB_CONN})…"

if [[ "$DB_CONN" == "pgsql" ]]; then
    PG_HOST="${DB_HOST:-127.0.0.1}"
    PG_PORT="${DB_PORT:-5433}"
    PG_USER="${DB_USERNAME:-moneyrecord_usr}"
    PG_PASS="${DB_PASSWORD:-MrSecure_PgPass_2026!}"
    PG_NAME="${DB_DATABASE:-moneyrecord}"

    PSQL_BIN="psql"
    if ! command -v psql >/dev/null 2>&1 && [[ -x /usr/lib/postgresql/16/bin/psql ]]; then
        PSQL_BIN="/usr/lib/postgresql/16/bin/psql"
    fi

    if [[ "$FILE" == *.gz ]]; then
        zcat "$FILE" | PGPASSWORD="$PG_PASS" "$PSQL_BIN" -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d "$PG_NAME"
    else
        PGPASSWORD="$PG_PASS" "$PSQL_BIN" -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d "$PG_NAME" < "$FILE"
    fi
elif [[ "$DB_CONN" == "sqlite" ]]; then
    SQLITE_PATH="${DB_DATABASE:-database/database.sqlite}"
    sqlite3 "$SQLITE_PATH" < "$FILE"
fi

echo "✓ Restored successfully into ${DB_CONN}."
