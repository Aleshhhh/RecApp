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

COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

# --- Development ---
FROM base AS dev
ARG WWWUSER=1000
ARG WWWGROUP=1000
RUN apk add --no-cache git unzip nodejs npm shadow \
    && groupmod -o -g "${WWWGROUP}" www-data \
    && usermod -o -u "${WWWUSER}" -g "${WWWGROUP}" www-data \
    && mkdir -p /home/www-data/.composer \
    && chown -R www-data:www-data /home/www-data
ENV HOME=/home/www-data
COPY docker/php/php-dev.ini /usr/local/etc/php/conf.d/99-recapp.ini
USER www-data

# --- Production ---
FROM base AS prod
COPY docker/php/php-prod.ini /usr/local/etc/php/conf.d/99-recapp.ini
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts
COPY --chown=www-data:www-data . .
RUN composer dump-autoload --optimize \
    && php artisan config:clear \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
