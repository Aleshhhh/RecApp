# syntax=docker/dockerfile:1.7
FROM php:8.4-fpm-alpine AS base

RUN apk add --no-cache \
    icu-dev libpq-dev libzip-dev libpng-dev libjpeg-turbo-dev freetype-dev \
    linux-headers $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) pdo_pgsql pgsql intl zip gd opcache bcmath pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

# pdfinfo: how many pages a PDF has (ADR-025)
RUN apk add --no-cache poppler-utils

COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

# --- Development ---
FROM base AS dev
ARG WWWUSER=1000
ARG WWWGROUP=1000
RUN apk add --no-cache git unzip nodejs npm shadow \
    && groupmod -o -g "${WWWGROUP}" www-data \
    && usermod -o -u "${WWWUSER}" -g "${WWWGROUP}" www-data \
    && mkdir -p /home/www-data/.composer /home/www-data/.npm \
    && chown -R www-data:www-data /home/www-data
ENV HOME=/home/www-data
COPY docker/php/php-dev.ini /usr/local/etc/php/conf.d/99-recapp.ini
COPY docker/php/zz-recapp-fpm.conf /usr/local/etc/php-fpm.d/zz-recapp.conf
USER www-data

# --- Production PHP Dependencies ---
FROM base AS vendor
COPY composer.json composer.lock ./
RUN --mount=type=cache,target=/root/.composer/cache \
    composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# --- Production Frontend Assets (Vite + Tailwind 4 + SCSS + Alpine.js) ---
FROM node:22-alpine AS assets
WORKDIR /app
RUN --mount=type=bind,source=package.json,target=package.json \
    --mount=type=bind,source=package-lock.json,target=package-lock.json \
    --mount=type=cache,target=/root/.npm \
    npm ci
COPY package.json vite.config.js ./
COPY resources ./resources
COPY --from=vendor /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN mkdir -p storage/framework/views \
    && npm run build

# --- Production ---
FROM base AS prod
COPY docker/php/php-prod.ini /usr/local/etc/php/conf.d/99-recapp.ini
COPY docker/php/zz-recapp-fpm.conf /usr/local/etc/php-fpm.d/zz-recapp.conf
COPY --chmod=755 docker/php/entrypoint-prod.sh /usr/local/bin/recapp-entrypoint
COPY --from=vendor --chown=www-data:www-data /var/www/html/vendor ./vendor
COPY --chown=www-data:www-data . .
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
RUN composer dump-autoload --optimize --classmap-authoritative \
    && php artisan view:cache \
    && php artisan event:cache \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
ENTRYPOINT ["/usr/local/bin/recapp-entrypoint"]
CMD ["php-fpm"]

# --- Nginx con la cartella public/ della stessa versione (compose.demo.yml) ---
FROM nginx:1.27-alpine AS web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=prod /var/www/html/public /var/www/html/public
