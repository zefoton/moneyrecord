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
if docker compose version >/dev/null 2>&1 && docker compose ps --status running 2>/dev/null | grep -q php; then
    docker compose exec -T php php artisan config:clear >/dev/null 2>&1 || true

    exec docker compose exec -T \
        -e APP_ENV=testing \
        -e APP_DEBUG=true \
        -e DB_CONNECTION=sqlite \
        -e DB_DATABASE=:memory: \
        -e CACHE_STORE=array \
        -e SESSION_DRIVER=array \
        -e QUEUE_CONNECTION=sync \
        -e TURNSTILE_SECRET_KEY= \
        -e TURNSTILE_SITE_KEY= \
        php php artisan test "$@"
else
    mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache database
    if [[ ! -f .env ]]; then
        cp .env.example .env
        sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' .env || true
    fi
    if [[ ! -f vendor/autoload.php ]]; then
        composer install --no-interaction --prefer-dist --ignore-platform-reqs
    fi
    if ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
        php artisan key:generate --force >/dev/null 2>&1 || true
    fi
    php artisan config:clear >/dev/null 2>&1 || true
    php artisan up >/dev/null 2>&1 || true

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
        php artisan test "$@"
fi
