#!/bin/sh
# Primo avvio e aggiornamenti della demo.
set -eu
cd "$(dirname "$0")/.."

new=0
if [ ! -f .env.demo ]; then
    new=1
    (umask 077; cp .env.demo.example .env.demo)
    sed -i "s|__APP_KEY__|base64:$(openssl rand -base64 32)|" .env.demo
    while grep -q '=__GENERA__$' .env.demo; do
        sed -i "0,/=__GENERA__$/s//=$(openssl rand -hex 24)/" .env.demo
    done
fi

dc() { docker compose --env-file .env.demo -f compose.demo.yml "$@"; }

dc build app nginx
dc up -d
dc run --rm mc 'mc alias set s http://silo:9000 "$S3_USER" "$S3_PASSWORD" && mc mb --ignore-existing "s/$S3_BUCKET"'
dc exec -T app php artisan migrate --force --seed
[ "$new" = 0 ] || dc exec -T app php artisan db:seed --class=DemoDataSeeder --force
