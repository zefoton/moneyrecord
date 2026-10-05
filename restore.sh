#!/usr/bin/env bash
# Restore backups/<file>.sql into the database, replacing its current contents.
#
#   ./restore.sh backups/moneyrecord_20261005_094255.sql
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

FILE="${1:-}"
if [ -z "$FILE" ] || [ ! -f "$FILE" ]; then
    echo "Usage: ./restore.sh <path-to-dump.sql>" >&2
    echo "Available:" >&2
    ls -1t backups/*.sql 2>/dev/null | head -5 >&2
    exit 1
fi

echo "▸ Restoring $FILE …"
docker compose exec -T mysql sh -c \
    'mariadb -uroot -p"$MYSQL_ROOT_PASSWORD" moneyrecord' < "$FILE"

echo "✓ Restored."
