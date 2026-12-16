#!/usr/bin/env bash
set -e
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction --working-dir=/var/www/html
php artisan storage:link --force
php artisan migrate --force
php artisan filament:assets
php artisan optimize:clear
php artisan optimize
