# Stage 1: pasang dependensi. Composer hanya ada di stage ini.
FROM composer:2.10.3 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# Stage 2: image yang dijalankan
FROM dunglas/frankenphp:1.14.3-php8.4-alpine

# apk upgrade memasang tambalan yang terbit setelah image dasar dibuat.
RUN apk upgrade --no-cache \
    && install-php-extensions pdo_mysql bcmath opcache \
    # Port 8000 tidak butuh hak istimewa, jadi hak itu dicabut dari FrankenPHP.
    && setcap -r /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /data/caddy /config/caddy

WORKDIR /app

# --chown membuat www-data bisa menulis ke storage dan bootstrap/cache.
COPY --from=vendor --chown=www-data:www-data /app /app

USER www-data

RUN php artisan package:discover

# 8000 untuk aplikasi, 8001 untuk metrik Prometheus
EXPOSE 8000 8001

CMD ["frankenphp", "run", "--config", "/app/Caddyfile", "--adapter", "caddyfile"]