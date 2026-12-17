#!/usr/bin/env bash
# scripts/00-laravel.sh
# Runs automatically on container startup via richarvey/nginx-php-fpm RUN_SCRIPTS=1

cd /var/www/html

# ── 0. Pastikan vendor/autoload.php siap sebelum artisan dipanggil ──────────────
if [ ! -f /var/www/html/vendor/autoload.php ]; then
    echo "[deploy] vendor/autoload.php missing, running composer install..."
    export COMPOSER_ALLOW_SUPERUSER=1
    composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction || true
fi

# ── 1. Clear semua cache lama agar ENV Railway terbaca fresh ──────────────────
echo "[deploy] Clearing old caches..."
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true
php artisan event:clear || true
php artisan filament:clear-cached-components || true

# ── 2. Discover packages & jalankan migrations sebelum config di-cache ───────
echo "[deploy] Discovering packages..."
php artisan package:discover --ansi || true

# Gunakan endpoint direct (non-pooler) untuk DDL migration agar tidak terkenaPgBouncer 25P02
echo "[deploy] Running database migrations..."
MIGRATE_HOST="${DB_HOST:-}"
if [[ "$MIGRATE_HOST" == *"-pooler."* ]]; then
    MIGRATE_HOST="${MIGRATE_HOST/-pooler./.}"
fi
DB_HOST="$MIGRATE_HOST" php artisan migrate --force || echo "[deploy] Warning: migrate failed (database might be waking up), continuing boot..."

# ── 3. Cache ulang untuk performa production (runtime tetap pakai pooler) ────
echo "[deploy] Caching config, routes, views, filament components..."
php artisan optimize || echo "[deploy] Warning: optimize failed"
php artisan filament:optimize || php artisan filament:cache-components || echo "[deploy] Warning: filament optimization failed"
php artisan icons:cache || echo "[deploy] Warning: icons:cache failed"

# ── 4. Queue worker (background) ─────────────────────────────────────────────
echo "[deploy] Starting queue worker in background..."
mkdir -p /var/www/html/storage/logs
nohup php artisan queue:work --sleep=3 --tries=3 --max-time=3600 --daemon > /var/www/html/storage/logs/queue.log 2>&1 &

echo "[deploy] Startup script completed. Nginx & PHP-FPM ready."
