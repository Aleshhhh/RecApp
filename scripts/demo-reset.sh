#!/bin/sh
# Cancella TUTTI i dati della demo e ricarica quelli di esempio.
set -eu
cd "$(dirname "$0")/.."

dc() { docker compose --env-file .env.demo -f compose.demo.yml "$@"; }

dc stop queue scheduler
dc run --rm mc 'mc alias set s http://silo:9000 "$S3_USER" "$S3_PASSWORD" && mc rm --recursive --force "s/$S3_BUCKET"'
dc exec -T redis redis-cli flushall
dc exec -T app php artisan migrate:fresh --drop-views --seed --force
dc exec -T app php artisan db:seed --class=DemoDataSeeder --force
dc start queue scheduler
