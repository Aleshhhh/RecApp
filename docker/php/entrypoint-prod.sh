#!/bin/sh
set -eu

if [ "${1:-}" = "php-fpm" ] && [ "${APP_ENV:-production}" = "production" ]; then
    php artisan optimize --no-interaction
fi

exec "$@"
