#!/usr/bin/env bash
# Run the test suite against an in-memory database with pgsql extension loaded.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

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
if [[ ! -f vendor/autoload.php ]]; then
    composer install --no-interaction --prefer-dist --ignore-platform-reqs
fi
if ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
    "$PHP_BIN" artisan key:generate --force >/dev/null 2>&1 || true
fi
"$PHP_BIN" artisan config:clear >/dev/null 2>&1 || true
"$PHP_BIN" artisan up >/dev/null 2>&1 || true

exec env \
    APP_ENV=testing \
    APP_DEBUG=true \
    DB_CONNECTION=sqlite \
    DB_DATABASE=:memory: \
    CACHE_STORE=array \
    SESSION_DRIVER=array \
    QUEUE_CONNECTION=sync \
    TURNSTILE_SECRET_KEY= \
    TURNSTILE_SITE_KEY= \
    PHP_INI_SCAN_DIR="${APP_DIR}/config/php:${PHP_INI_SCAN_DIR:-}" \
    "$PHP_BIN" artisan test "$@"
