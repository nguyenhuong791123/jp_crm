FROM php:8.3-fpm-alpine

# システム依存パッケージ
RUN apk add --no-cache \
    nginx \
    supervisor \
    postgresql-dev \
    libpng-dev \
    libzip-dev \
    oniguruma-dev \
    curl \
    unzip \
    git

# PHP拡張
RUN docker-php-ext-install \
    pdo \
    pdo_pgsql \
    pgsql \
    mbstring \
    gd \
    zip \
    bcmath \
    opcache

# Composer
COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# 依存関係インストール（キャッシュ最適化）
COPY composer.json ./
RUN COMPOSER_NO_AUDIT=1 composer install \
    --no-dev \
    --no-scripts \
    --prefer-dist \
    --no-interaction \
    --no-autoloader

# アプリコードコピー
COPY . .

# ディレクトリ作成・パーミッション設定
RUN mkdir -p bootstrap/cache \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# オートローダー生成（--no-scripts でスクリプト実行を避ける）
RUN composer dump-autoload --optimize --no-scripts

# nginx設定
COPY docker/nginx.conf /etc/nginx/nginx.conf

# supervisor設定
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# PHP-FPM設定
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/www.conf

# 起動スクリプト
COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

EXPOSE 8080

ENTRYPOINT ["/entrypoint.sh"]
