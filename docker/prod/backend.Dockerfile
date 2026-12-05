# syntax=docker/dockerfile:1
# Immagine di produzione del backend Laravel (PHP-FPM), con codice e vendor inclusi.

FROM php:8.3-fpm AS base

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev libonig-dev libxml2-dev unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd pdo_mysql mysqli zip bcmath mbstring exif pcntl xml opcache \
    && rm -rf /var/lib/apt/lists/*

COPY docker/prod/php.ini /usr/local/etc/php/conf.d/zz-production.ini

WORKDIR /var/www/html

# --- Dipendenze Composer e autoload ottimizzato ---
FROM base AS build

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY backend/ ./
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache

# --- Runtime ---
FROM base

COPY --from=build /var/www/html /var/www/html
COPY docker/prod/backend-entrypoint.sh /usr/local/bin/backend-entrypoint

ENTRYPOINT ["backend-entrypoint"]
CMD ["php-fpm"]
