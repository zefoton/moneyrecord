#!/usr/bin/env bash
# Restore backups/<file>.sql or <file>.sql.gz into PostgreSQL database.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

if [[ -f .env ]]; then
    set -a; source .env; set +a
fi

FILE="${1:-}"
if [ -z "$FILE" ] || [ ! -f "$FILE" ]; then
    echo "Usage: ./restore.sh <path-to-dump.sql|.sql.gz>" >&2
    echo "Available:" >&2
    ls -1t backups/*.sql* 2>/dev/null | head -5 >&2
    exit 1
fi

echo "▸ Restoring $FILE (PostgreSQL)…"

PG_USER="${DB_USERNAME:-moneyrecord_usr}"
PG_PASS="${DB_PASSWORD:-MrSecure_PgPass_2026!}"
PG_NAME="${DB_DATABASE:-moneyrecord}"

if docker ps --format '{{.Names}}' | grep -q '^moneyrecord2_postgres$'; then
    if [[ "$FILE" == *.gz ]]; then
        zcat "$FILE" | docker exec -i -e PGPASSWORD="$PG_PASS" moneyrecord2_postgres psql -U "$PG_USER" -d "$PG_NAME"
    else
        docker exec -i -e PGPASSWORD="$PG_PASS" moneyrecord2_postgres psql -U "$PG_USER" -d "$PG_NAME" < "$FILE"
    fi
else
    PG_HOST="${DB_HOST:-127.0.0.1}"
    PG_PORT="${DB_PORT:-5433}"
    PSQL_BIN="psql"
    if ! command -v psql >/dev/null 2>&1 && [[ -x /usr/lib/postgresql/16/bin/psql ]]; then
        PSQL_BIN="/usr/lib/postgresql/16/bin/psql"
    fi

    if [[ "$FILE" == *.gz ]]; then
        zcat "$FILE" | PGPASSWORD="$PG_PASS" "$PSQL_BIN" -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d "$PG_NAME"
    else
        PGPASSWORD="$PG_PASS" "$PSQL_BIN" -h "$PG_HOST" -p "$PG_PORT" -U "$PG_USER" -d "$PG_NAME" < "$FILE"
    fi
fi

echo "✓ Restored successfully into PostgreSQL."
