# syntax=docker/dockerfile:1

# PHP packages, without development tools.
FROM dunglas/frankenphp:1.14.1-php8.5 AS base
# timezonedb: the newest time zone rules. Manitoba stopped changing its clocks in
# 2026, which the database built into PHP may not know yet.
RUN install-php-extensions pdo_pgsql intl gd exif zip opcache timezonedb

FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader
COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-dev --optimize

# CSS built by Vite.
FROM node:26-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

FROM base
WORKDIR /app
COPY --from=vendor /app .
COPY --from=assets /app/public/build ./public/build
COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-app.ini"
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/entrypoint

# Render refuses to start a binary that carries file capabilities, and the app
# listens on a high port, so it needs none.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && setcap -r /usr/local/bin/frankenphp \
    && chown -R www-data:www-data storage bootstrap/cache /data/caddy /config/caddy
USER www-data

ENV PORT=10000 LOG_CHANNEL=stderr
EXPOSE 10000

# The base image's health check asks the admin port, which is turned off here.
HEALTHCHECK NONE

ENTRYPOINT ["entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
