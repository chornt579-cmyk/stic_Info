# syntax=docker/dockerfile:1

# ==============================================================================
# Stage 1: Build Frontend Assets (Vite + Tailwind CSS v4)
# ==============================================================================
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json vite.config.js ./
RUN npm ci --ignore-scripts

COPY resources ./resources
COPY app ./app
RUN npm run build

# ==============================================================================
# Stage 2: Production PHP 8.4-FPM + Nginx Container for Cloud Run / Render
# ==============================================================================
FROM php:8.4-fpm-alpine AS production

WORKDIR /var/www/html

# Install runtime dependencies and compile required PHP extensions
RUN apk add --no-cache \
        bash \
        curl \
        icu-libs \
        libpq \
        libzip \
        nginx \
        oniguruma \
        supervisor \
        unzip \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        icu-dev \
        libzip-dev \
        oniguruma-dev \
        postgresql-dev \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        intl \
        mbstring \
        opcache \
        pcntl \
        pgsql \
        pdo_pgsql \
        zip \
    && apk del .build-deps

# Install Composer 2
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install production PHP dependencies first for layer caching
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

# Copy application source and Vite-built assets
COPY . .
COPY --from=assets /app/public/build ./public/build

# Generate optimized autoloader and discover Laravel packages
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi \
    && php artisan storage:link || true

# Copy container configuration files
RUN mkdir -p /etc/supervisor/conf.d /run/nginx /var/lib/nginx /var/log/nginx
COPY docker/php.ini /usr/local/etc/php/conf.d/99-production.ini
COPY docker/www.conf /usr/local/etc/php-fpm.d/zz-www.conf
COPY docker/nginx.conf /etc/nginx/http.d/default.conf.template
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# Normalize LF line endings and set executable permissions
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["web"]
