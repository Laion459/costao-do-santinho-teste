FROM php:8.3-fpm-alpine AS base

# System deps
RUN apk add --no-cache \
        bash \
        git \
        curl \
        libzip-dev \
        zip \
        unzip \
        oniguruma-dev \
        icu-dev \
        autoconf \
        g++ \
        make \
    && docker-php-ext-install pdo pdo_mysql mbstring intl bcmath zip \
    && apk del autoconf g++ make

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy composer manifest first for layer caching
COPY composer.json ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist || true

# Copy app
COPY . .

# Finalize composer + permissions
RUN composer install --no-interaction --no-dev --optimize-autoloader --prefer-dist \
    && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 8000

# Entrypoint waits for DB, runs migrations, then starts artisan serve.
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
