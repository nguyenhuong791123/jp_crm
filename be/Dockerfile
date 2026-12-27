FROM php:8.3-fpm-alpine AS builder

RUN apk add --no-cache \
    mysql-dev \
    libzip-dev \
    unzip \
    curl \
    git \
    openssl \
    && docker-php-ext-install pdo pdo_mysql zip bcmath pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist \
    --no-interaction

COPY . .
RUN composer dump-autoload --optimize

FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    mysql-dev \
    libzip-dev \
    nginx \
    curl \
    openssl \
    && docker-php-ext-install pdo pdo_mysql zip bcmath pcntl

WORKDIR /var/www/html

COPY --from=builder /var/www/html /var/www/html
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/www.conf
COPY docker/start.sh /start.sh

RUN chmod +x /start.sh \
    && mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && chmod -R 777 storage bootstrap/cache

EXPOSE 8000

HEALTHCHECK --interval=15s --timeout=10s --retries=10 --start-period=90s \
    CMD curl -f http://localhost:8000/api/health/ready || exit 1

CMD ["/start.sh"]
