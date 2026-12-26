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

# .env ファイルを環境変数から生成（config:cache が必要とする場合に備えて）
cat > /var/www/html/.env <<EOF
APP_NAME="${APP_NAME:-J PREP 新CRMシステム}"
APP_ENV=${APP_ENV:-local}
APP_DEBUG=${APP_DEBUG:-true}
APP_URL=${APP_URL:-http://localhost}
APP_KEY=${APP_KEY:-base64:dGhpcy1pcy1hLTMyLWNoYXJhY3Rlci1rZXkxMjM=}
DB_CONNECTION=pgsql
DB_HOST=${DB_HOST:-db}
DB_PORT=${DB_PORT:-5432}
DB_DATABASE=${DB_DATABASE:-jprep_crm}
DB_USERNAME=${DB_USERNAME:-jprep}
DB_PASSWORD=${DB_PASSWORD:-jprep_pass}
CACHE_DRIVER=${CACHE_DRIVER:-file}
SESSION_DRIVER=${SESSION_DRIVER:-file}
QUEUE_CONNECTION=${QUEUE_CONNECTION:-sync}
MAIL_MAILER=${MAIL_MAILER:-smtp}
MAIL_HOST=${MAIL_HOST:-mailpit}
MAIL_PORT=${MAIL_PORT:-1025}
MAIL_USERNAME=${MAIL_USERNAME:-}
MAIL_PASSWORD=${MAIL_PASSWORD:-}
MAIL_ENCRYPTION=${MAIL_ENCRYPTION:-}
MAIL_FROM_ADDRESS=${MAIL_FROM_ADDRESS:-noreply@jprep.co.jp}
MAIL_FROM_NAME="${MAIL_FROM_NAME:-J PREP 新CRMシステム}"
JWT_SECRET=${JWT_SECRET:-jwt-secret-key-for-jprep-crm-demo-2026}
SETTING_ENCRYPT_KEY=${SETTING_ENCRYPT_KEY:-encrypt-key-32chars-for-settings}
EOF

# 古いキャッシュがあればクリアして再生成
php artisan config:clear || true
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
