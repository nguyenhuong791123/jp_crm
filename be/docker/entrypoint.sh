#!/bin/sh
set -e

echo "=== J PREP CRM バックエンド起動 ==="

# 安全確認: APP_ENV=testing は本番コンテナでは禁止する
# (testing モードでは demo_token_{id} 形式の固定トークンが認証を通過してしまうため)
if [ "$APP_ENV" = "testing" ]; then
    echo "危険: APP_ENV=testing は本番・デモコンテナでは使用できません。APP_ENV を production または local に変更してください。"
    exit 1
fi

# DB接続待機（healthcheckで保証されているが念のため）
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

# APP_KEY生成（ダミー値または未設定の場合のみ生成）
# 注意: 既存データの暗号化に使われているため、本番では環境変数で固定すること
DUMMY_KEY="base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA="
if [ -z "$APP_KEY" ] || [ "$APP_KEY" = "$DUMMY_KEY" ]; then
    echo "APP_KEY生成中..."
    php artisan key:generate --force
    echo "警告: APP_KEY を自動生成しました。本番環境では .env で固定してください。"
fi

# マイグレーション実行
echo "マイグレーション実行中..."
php artisan migrate --force

# シード実行: 初回のみ実行するためフラグファイルを使用する
# フラグファイルは named volume (be/storage) に保存され、コンテナ再起動後も保持される
SEED_FLAG="/var/www/html/storage/app/.seeded"
if [ ! -f "$SEED_FLAG" ]; then
    echo "シードデータ投入中（初回のみ）..."
    php artisan db:seed --force
    touch "$SEED_FLAG"
    echo "シード完了。"
else
    echo "シード済みフラグを確認しました。シードをスキップします。"
fi

# キャッシュクリア（設定・ルートキャッシュは起動ごとにクリアして最新化）
php artisan config:clear
php artisan route:clear

echo "=== 起動完了。supervisordを開始します ==="
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
