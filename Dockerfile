# Tahap 1: Build asset frontend (Tailwind/Vite)
FROM node:22-alpine AS build-assets
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

# Tahap 2: Image final PHP 8.3 + Nginx (ServerSideUp)
FROM serversideup/php:8.3-fpm-nginx

USER root

RUN install-php-extensions pdo_pgsql intl zip

WORKDIR /var/www/html

ENV COMPOSER_ALLOW_SUPERUSER=1

COPY --chown=www-data:www-data . .

# Salin hasil build asset dari tahap 1 ke folder public
COPY --from=build-assets --chown=www-data:www-data /app/public/build /var/www/html/public/build

# Install PHP dependencies saat build agar vendor/autoload.php sudah tersedia di dalam image
RUN composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts

COPY --chmod=755 scripts/00-laravel.sh /etc/entrypoint.d/99-laravel.sh
RUN sed -i 's/\r$//' /etc/entrypoint.d/99-laravel.sh && chmod +x /etc/entrypoint.d/99-laravel.sh
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 8080

ENV NGINX_WEBROOT=/var/www/html/public
ENV SSL_MODE=off
ENV PHP_OPCACHE_ENABLE=1
ENV APP_ENV=production
ENV APP_DEBUG=false
ENV LOG_CHANNEL=stderr
ENV SESSION_DRIVER=file
ENV CACHE_STORE=file

USER www-data
