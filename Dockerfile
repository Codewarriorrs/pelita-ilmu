# Tahap 1: Build asset frontend (Tailwind/Vite)
FROM node:20-alpine AS build-assets
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

# Tahap 2: Image final PHP 8.3 + Nginx (Fly.io / Railway)
FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    bash \
    curl \
    git \
    nginx \
    unzip \
    tzdata

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions intl pdo_pgsql pgsql zip gd opcache pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY . /var/www/html
COPY --from=build-assets /app/public/build /var/www/html/public/build

RUN rm -f /var/www/html/bootstrap/cache/*.php \
    && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts \
    && php artisan package:discover --ansi \
    && mkdir -p /var/www/html/storage/logs /var/www/html/storage/framework/cache /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views /var/www/html/bootstrap/cache /run/nginx \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

RUN cat <<'EOF' > /etc/nginx/http.d/default.conf
server {
    listen 8080 default_server;
    listen [::]:8080 default_server;
    server_name _;

    root /var/www/html/public;
    index index.php index.html;
    client_max_body_size 32M;

    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_proxied any;
    gzip_comp_level 6;
    gzip_types text/plain text/css text/xml application/json application/javascript application/rss+xml application/atom+xml image/svg+xml;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        try_files $uri =404;
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 120;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

RUN cat <<'EOF' > /usr/local/etc/php/conf.d/production.ini
memory_limit = 256M
upload_max_filesize = 32M
post_max_size = 32M
opcache.enable = 1
opcache.enable_cli = 0
opcache.memory_consumption = 128
opcache.interned_strings_buffer = 16
opcache.max_accelerated_files = 10000
opcache.validate_timestamps = 0
EOF

RUN sed -i 's/\r$//' /var/www/html/scripts/*.sh \
    && chmod +x /var/www/html/scripts/*.sh

RUN cat <<'EOF' > /start.sh
#!/usr/bin/env bash
set -e
/var/www/html/scripts/00-laravel.sh
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
php-fpm -D
exec nginx -g "daemon off;"
EOF
RUN chmod +x /start.sh

EXPOSE 8080

ENV APP_ENV=production
ENV APP_DEBUG=false
ENV LOG_CHANNEL=stderr
ENV SESSION_DRIVER=database
ENV CACHE_STORE=database
ENV QUEUE_CONNECTION=database

CMD ["/start.sh"]
