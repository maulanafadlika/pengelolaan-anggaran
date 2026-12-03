#!/bin/sh
# Menyiapkan aplikasi otomatis saat container app menyala (lokal saja).
set -e
cd /var/www/html

[ -f .env ] || cp .env.example .env
[ -f vendor/autoload.php ] || composer install --no-interaction --prefer-dist
grep -q '^APP_KEY=.\+' .env || php artisan key:generate --force --no-interaction

if [ "$APP_ENV" != "production" ]; then
    php artisan migrate --force --no-interaction
fi

exec "$@"
