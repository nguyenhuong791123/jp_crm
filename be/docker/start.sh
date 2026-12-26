#!/bin/sh
set -e

cd /var/www/html

# Wait for DB
echo "データベース接続を待機中..."
until php -r "new PDO('pgsql:host=${DB_HOST:-db};port=${DB_PORT:-5432};dbname=${DB_DATABASE:-jprep_crm}', '${DB_USERNAME:-jprep}', '${DB_PASSWORD:-jprep_pass}');" 2>/dev/null; do
    echo "データベース未接続 - 2秒後に再試行..."
    sleep 2
done
echo "データベース接続完了。"

# Generate app key if not set
if [ -z "$APP_KEY" ]; then
    echo "APP_KEY を生成中..."
    php artisan key:generate --force
fi

# Cache config for performance
php artisan config:cache || true

# Run migrations
echo "マイグレーションを実行中..."
php artisan migrate --force --no-interaction

# Run seeds (idempotent)
echo "シードデータを投入中..."
php artisan db:seed --force --no-interaction

echo "PHP-FPM を起動中..."
# Start PHP-FPM in background
php-fpm -D

echo "nginx を起動中..."
# Start nginx in foreground
exec nginx -g "daemon off;"
