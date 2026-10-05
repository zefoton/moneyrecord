#!/usr/bin/env bash
# Dump the live database to backups/ with a timestamped filename.
#
# Exists because the database is the only irreplaceable thing in this project:
# the schema and the code are in git, but the imported financial records are
# not. Keep this in the habit of running it before any bulk data change.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

mkdir -p backups
STAMP="$(date +%Y%m%d_%H%M%S)"
OUT="backups/moneyrecord_${STAMP}.sql"

echo "▸ Dumping database…"
# --single-transaction keeps the dump consistent without locking tables out of
# the running app.
docker compose exec -T mysql sh -c \
    'mariadb-dump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction \
     --routines --events moneyrecord' > "$OUT"

# A dump that captured no rows would be worse than no dump at all, because it
# looks like a successful backup.
if ! grep -q 'INSERT INTO' "$OUT"; then
    echo "✗ Dump contains no INSERT statements — treating as failure." >&2
    rm -f "$OUT"
    exit 1
fi

echo "✓ $OUT ($(du -h "$OUT" | cut -f1))"
