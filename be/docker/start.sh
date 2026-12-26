#!/bin/sh
set -e

echo "Starting J PREP CRM Backend..."

# Wait for DB
echo "Waiting for database..."
until php -r "
try {
    \$pdo = new PDO('pgsql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_DATABASE'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));
    echo 'DB connected';
} catch (Exception \$e) {
    exit(1);
}
" 2>/dev/null; do
    echo "Database not ready, waiting..."
    sleep 3
done

echo "Database is ready!"

# Generate app key if needed
if [ -z "$APP_KEY" ] || [ "$APP_KEY" = "base64:" ]; then
    php artisan key:generate --force
fi

# Run migrations
php artisan migrate --force --no-interaction

# Run seeds (idempotent)
php artisan db:seed --force --no-interaction

# Create MinIO bucket
php artisan storage:setup 2>/dev/null || true

# Start PHP-FPM in background
php-fpm -D

# Start nginx
echo "Starting nginx on port 8000..."
nginx -g "daemon off;"