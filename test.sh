#!/usr/bin/env bash
# Run the test suite against an in-memory SQLite database.
#
# IMPORTANT: do NOT run `php artisan test` inside the php container directly.
# docker-compose injects DB_CONNECTION=mysql, and Laravel's .env loader
# overrides PHPUnit's <env> values, so the suite would run RefreshDatabase
# against the real MySQL database and wipe it. This script is the safe entry point.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

# A cached config would override PHPUnit's env and point tests at MySQL.
docker compose exec -T php php artisan config:clear >/dev/null 2>&1 || true

exec docker compose exec -T \
    -e DB_CONNECTION=sqlite \
    -e DB_DATABASE=:memory: \
    php php artisan test "$@"
