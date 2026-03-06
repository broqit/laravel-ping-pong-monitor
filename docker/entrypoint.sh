#!/bin/sh
set -e

cd /var/www/html

mkdir -p database storage/logs storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache
touch database/database.sqlite

if [ ! -f .env ]; then
    cp .env.example .env
fi

if ! grep -q "^APP_KEY=base64:" .env; then
    php artisan key:generate --force
fi

php artisan migrate --force

exec "$@"
