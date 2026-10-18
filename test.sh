#!/usr/bin/env bash
# Run the test suite against the PostgreSQL test database (moneyrecord_test).
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

if [[ -f .env ]]; then
    set -a; source .env; set +a
fi

PG_USER="${DB_USERNAME:-moneyrecord_usr}"
PG_PASS="${DB_PASSWORD:-MrSecure_PgPass_2026!}"

if docker ps --format '{{.Names}}' | grep -q '^moneyrecord2_php$'; then
    # Ensure test database exists in postgres container
    docker exec -i -e PGPASSWORD="$PG_PASS" moneyrecord2_postgres psql -U "$PG_USER" -d postgres -tc "SELECT 1 FROM pg_database WHERE datname='moneyrecord_test'" 2>/dev/null | grep -q 1 || \
    docker exec -i -e PGPASSWORD="$PG_PASS" moneyrecord2_postgres psql -U "$PG_USER" -d postgres -c "CREATE DATABASE moneyrecord_test;" >/dev/null 2>&1 || true

    # Clear cached config before testing
    docker exec -i moneyrecord2_php php artisan config:clear >/dev/null 2>&1 || true

    exec docker exec -i \
        -e APP_ENV=testing \
        -e APP_DEBUG=true \
        -e DB_CONNECTION=pgsql \
        -e DB_HOST=postgres \
        -e DB_PORT=5432 \
        -e DB_DATABASE=moneyrecord_test \
        -e DB_USERNAME="$PG_USER" \
        -e DB_PASSWORD="$PG_PASS" \
        -e CACHE_STORE=array \
        -e SESSION_DRIVER=array \
        -e QUEUE_CONNECTION=sync \
        -e TURNSTILE_SECRET_KEY= \
        -e TURNSTILE_SITE_KEY= \
        moneyrecord2_php php artisan test "$@"
fi

# Fallback if executing outside container
export PHP_INI_SCAN_DIR="${APP_DIR}/config/php:${PHP_INI_SCAN_DIR:-}"

find_php_bin() {
  if [[ -x /www/server/php/84/bin/php ]]; then
    echo "/www/server/php/84/bin/php"
    return 0
  fi
  if command -v php >/dev/null 2>&1; then
    command -v php
    return 0
  fi
  echo "php"
}

PHP_BIN="$(find_php_bin)"

mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache config/php
if [[ ! -f config/php/pgsql.ini ]]; then
    printf 'extension=pdo_pgsql\nextension=pgsql\n' > config/php/pgsql.ini
fi
if [[ ! -f .env ]]; then
    cp .env.example .env
fi
"$PHP_BIN" artisan config:clear >/dev/null 2>&1 || true

exec env \
    APP_ENV=testing \
    APP_DEBUG=true \
    DB_CONNECTION=pgsql \
    DB_HOST=127.0.0.1 \
    DB_PORT=5433 \
    DB_DATABASE=moneyrecord_test \
    DB_USERNAME="$PG_USER" \
    DB_PASSWORD="$PG_PASS" \
    CACHE_STORE=array \
    SESSION_DRIVER=array \
    QUEUE_CONNECTION=sync \
    TURNSTILE_SECRET_KEY= \
    TURNSTILE_SITE_KEY= \
    PHP_INI_SCAN_DIR="${APP_DIR}/config/php:${PHP_INI_SCAN_DIR:-}" \
    "$PHP_BIN" artisan test "$@"
