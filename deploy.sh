#!/usr/bin/env bash
set -e
export COMPOSER_ALLOW_SUPERUSER=1
echo ">>> [Step 1/6] Composer install..."
composer install --no-dev --optimize-autoloader --no-interaction --working-dir=/var/www/html
echo ">>> [Step 2/6] Storage link..."
php artisan storage:link --force
echo ">>> [Step 3/6] Database migrations..."
php artisan migrate --force
echo ">>> [Step 4/6] Filament assets..."
php artisan filament:assets
echo ">>> [Step 5/6] Clear old caches..."
php artisan optimize:clear
echo ">>> [Step 6/6] Rebuild caches..."
php artisan optimize
