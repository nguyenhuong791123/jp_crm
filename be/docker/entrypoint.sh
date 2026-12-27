#!/bin/sh
set -e

echo "=== J PREP CRM バックエンド起動 ==="

# 安全確認: APP_ENV=testing は本番コンテナでは禁止する
if [ "$APP_ENV" = "testing" ]; then
    echo "危険: APP_ENV=testing は本番・デモコンテナでは使用できません。APP_ENV を production または local に変更してください。"
    exit 1
fi

# DB接続待機
echo "DB接続確認中..."
until php -r "
try {
    \$dsn = 'pgsql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_DATABASE');
    new PDO(\$dsn, getenv('DB_USERNAME'), getenv('DB_PASSWORD'));
    exit(0);
} catch(Exception \$e) {
    exit(1);
}
" 2>/dev/null; do
    echo "DB待機中..."
    sleep 2
done
echo "DB接続OK"

# .env ファイルが存在しない場合は環境変数から生成する
if [ ! -f /var/www/html/.env ]; then
    echo ".env ファイルを環境変数から生成中..."
    cat > /var/www/html/.env <<EOF
APP_NAME="${APP_NAME:-J PREP CRM}"
APP_ENV=${APP_ENV:-local}
APP_KEY=${APP_KEY:-}
APP_DEBUG=${APP_DEBUG:-false}
APP_URL=${APP_URL:-http://localhost:8080}

DB_CONNECTION=${DB_CONNECTION:-pgsql}
DB_HOST=${DB_HOST:-db}
DB_PORT=${DB_PORT:-5432}
DB_DATABASE=${DB_DATABASE:-jprep_crm}
DB_USERNAME=${DB_USERNAME:-jprep}
DB_PASSWORD=${DB_PASSWORD:-jprep_pass}

CACHE_DRIVER=${CACHE_DRIVER:-database}
SESSION_DRIVER=${SESSION_DRIVER:-database}
QUEUE_CONNECTION=${QUEUE_CONNECTION:-database}

MAIL_MAILER=${MAIL_MAILER:-smtp}
MAIL_HOST=${MAIL_HOST:-mailpit}
MAIL_PORT=${MAIL_PORT:-1025}
MAIL_USERNAME=${MAIL_USERNAME:-}
MAIL_PASSWORD=${MAIL_PASSWORD:-}
MAIL_ENCRYPTION=${MAIL_ENCRYPTION:-}
MAIL_FROM_ADDRESS=${MAIL_FROM_ADDRESS:-noreply@jprep.co.jp}
MAIL_FROM_NAME="${MAIL_FROM_NAME:-J PREP CRM}"

GOOGLE_CLIENT_ID=${GOOGLE_CLIENT_ID:-dummy-client-id.apps.googleusercontent.com}
ENCRYPTION_KEY=${ENCRYPTION_KEY:-demo-encryption-key-32chars-local}
FRONTEND_URL=${FRONTEND_URL:-http://localhost:3000}
EOF
    echo ".env ファイルを生成しました。"
fi

# APP_KEY生成（ダミー値または未設定の場合のみ生成）
DUMMY_KEY="base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA="
CURRENT_KEY=$(grep '^APP_KEY=' /var/www/html/.env | cut -d'=' -f2-)
if [ -z "$CURRENT_KEY" ] || [ "$CURRENT_KEY" = "$DUMMY_KEY" ]; then
    echo "APP_KEY生成中..."
    php /var/www/html/artisan key:generate --force
    echo "警告: APP_KEY を自動生成しました。本番環境では .env で固定してください。"
fi

# bootstrap/cache ディレクトリが書き込み可能であることを確認
mkdir -p /var/www/html/bootstrap/cache
chown -R www-data:www-data /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/bootstrap/cache

# storage ディレクトリのパーミッション確認
mkdir -p \
    /var/www/html/storage/app/public \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs
chown -R www-data:www-data /var/www/html/storage
chmod -R 775 /var/www/html/storage

# キャッシュをクリアしてからキャッシュを再生成（設定を確実に読み込む）
echo "設定キャッシュをクリア中..."
php /var/www/html/artisan config:clear 2>/dev/null || true
php /var/www/html/artisan route:clear 2>/dev/null || true
php /var/www/html/artisan view:clear 2>/dev/null || true

# マイグレーション実行
echo "マイグレーション実行中..."
php /var/www/html/artisan migrate --force

# シード実行: 初回のみ
SEED_FLAG="/var/www/html/storage/app/.seeded"
if [ ! -f "$SEED_FLAG" ]; then
    echo "シードデータ投入中（初回のみ）..."
    php /var/www/html/artisan db:seed --force
    touch "$SEED_FLAG"
    echo "シード完了。"
else
    echo "シード済みフラグを確認しました。シードをスキップします。"
fi

# 設定キャッシュを再生成（本番向け最適化）
echo "設定・ルートキャッシュを生成中..."
php /var/www/html/artisan config:cache
php /var/www/html/artisan route:cache

echo "=== 起動完了。supervisordを開始します ==="
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
