#!/bin/sh
set -e

cd /var/www/html

# RSA 鍵ペアを生成（初回のみ）
JWT_KEYS_DIR="/var/www/html/storage/jwt"
mkdir -p "${JWT_KEYS_DIR}"

if [ ! -f "${JWT_KEYS_DIR}/private.pem" ]; then
    echo "RSA鍵ペアを生成中..."
    openssl genrsa -out "${JWT_KEYS_DIR}/private.pem" 2048
    openssl rsa -in "${JWT_KEYS_DIR}/private.pem" -pubout -out "${JWT_KEYS_DIR}/public.pem"
    chmod 600 "${JWT_KEYS_DIR}/private.pem"
    echo "RSA鍵ペアを生成しました。"
fi

JWT_PRIVATE_KEY_CONTENT=$(cat "${JWT_KEYS_DIR}/private.pem")
JWT_PUBLIC_KEY_CONTENT=$(cat "${JWT_KEYS_DIR}/public.pem")

# Wait for DB
echo "データベース接続を待機中..."
until php -r "new PDO('mysql:host=${DB_HOST:-db};port=${DB_PORT:-3306};dbname=${DB_DATABASE:-jprep_crm}', '${DB_USERNAME:-jprep}', '${DB_PASSWORD:-jprep_pass}');" 2>/dev/null; do
    echo "データベース未接続 - 2秒後に再試行..."
    sleep 2
done
echo "データベース接続完了。"

# .env ファイルを環境変数から生成
cat > /var/www/html/.env <<ENVEOF
APP_NAME="${APP_NAME:-J PREP 新CRMシステム}"
APP_ENV=${APP_ENV:-local}
APP_DEBUG=${APP_DEBUG:-true}
APP_URL=${APP_URL:-http://localhost}
APP_KEY=${APP_KEY:-base64:dGhpcy1pcy1hLTMyLWNoYXJhY3Rlci1rZXkxMjM=}
DB_CONNECTION=mysql
DB_HOST=${DB_HOST:-db}
DB_PORT=${DB_PORT:-3306}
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
JWT_ALGO=${JWT_ALGO:-RS256}
SETTING_ENCRYPT_KEY=${SETTING_ENCRYPT_KEY:-encrypt-key-32chars-for-settings1}
ENVEOF

# RSA鍵を.envに追記（ヒアドキュメントで複数行対応）
php -r "
\$private = file_get_contents('${JWT_KEYS_DIR}/private.pem');
\$public  = file_get_contents('${JWT_KEYS_DIR}/public.pem');
\$privB64 = base64_encode(\$private);
\$pubB64  = base64_encode(\$public);
file_put_contents('/var/www/html/.env', PHP_EOL . 'JWT_PRIVATE_KEY=' . \$privB64 . PHP_EOL . 'JWT_PUBLIC_KEY=' . \$pubB64 . PHP_EOL, FILE_APPEND);
"

# 古いキャッシュがあればクリアして再生成
php artisan config:clear 2>/dev/null || true
php artisan config:cache 2>/dev/null || true

# Run migrations
echo "マイグレーションを実行中..."
php artisan migrate --force --no-interaction

# Run seeds (idempotent)
echo "シードデータを投入中..."
php artisan db:seed --force --no-interaction

echo "PHP-FPM を起動中..."
php-fpm -D

echo "nginx を起動中..."
exec nginx -g "daemon off;"
