#!/bin/sh
set -e

cd /var/www/html

# Wait for DB
echo "Waiting for database..."
until php -r "new PDO('pgsql:host=${DB_HOST:-db};port=${DB_PORT:-5432};dbname=${DB_DATABASE:-jprep_crm}', '${DB_USERNAME:-jprep}', '${DB_PASSWORD:-jprep_pass}');" 2>/dev/null; do
    sleep 2
done
echo "Database is ready."

# Run migrations
php artisan migrate --force --no-interaction

# Run seeds (idempotent)
php artisan db:seed --force --no-interaction

# Start PHP-FPM in background
php-fpm -D

# Start nginx in foreground
nginx -g "daemon off;"