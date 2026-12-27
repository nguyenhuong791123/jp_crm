#!/bin/sh
set -e

echo "=== J PREP CRM バックエンド起動 ==="

# DB接続待機（healthcheckで保証されているが念のため）
echo "DB接続確認中..."
until php artisan db:monitor --databases=pgsql 2>/dev/null || php -r "
try {
    new PDO('pgsql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_DATABASE'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));
    exit(0);
} catch(Exception \$e) {
    exit(1);
}
"; do
    echo "DB待機中..."
    sleep 2
done
echo "DB接続OK"

# APP_KEY生成（未設定の場合）
if [ "$APP_KEY" = "base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=" ] || [ -z "$APP_KEY" ]; then
    echo "APP_KEY生成中..."
    php artisan key:generate --force
fi

# マイグレーション実行
echo "マイグレーション実行中..."
php artisan migrate --force

# シード実行（初回のみ）
echo "シードデータ投入中..."
php artisan db:seed --force

# キャッシュクリア
php artisan config:clear
php artisan route:clear

echo "=== 起動完了。supervisordを開始します ==="
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
