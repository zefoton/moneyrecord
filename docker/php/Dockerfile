ARG PHP_VERSION=8.3
FROM php:${PHP_VERSION}-fpm-alpine

# --- System packages ---
RUN apk add --no-cache \
        git curl libzip-dev icu-dev oniguruma-dev freetype-dev \
        libjpeg-turbo-dev libpng-dev linux-headers $PHPIZE_DEPS \
        postgresql-dev openldap-dev \
        mariadb-client \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath intl opcache pcntl pdo_mysql pdo_pgsql zip gd sockets exif \
    && pecl install redis excimer \
    && docker-php-ext-enable redis excimer \
    && apk del $PHPIZE_DEPS

# --- Composer ---
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# --- PHP production config ---
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/98-opcache.ini

WORKDIR /var/www/html

# --- Dependency layer (cached unless composer files change) ---
COPY composer.json composer.lock ./
RUN composer install \
      --no-dev \
      --no-scripts \
      --no-autoloader \
      --prefer-dist \
      --no-interaction

# --- Application source layer ---
COPY . .
# No --classmap-authoritative: new app classes must stay discoverable at runtime
# in local/dev, where the source tree is bind-mounted over this layer.
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/cache/data storage/framework/sessions \
                storage/framework/views storage/logs bootstrap/cache \
    && rm -f database/database.sqlite \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 9000
CMD ["php-fpm"]
