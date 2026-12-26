# ステージ1: Flutter Web ビルド
FROM ghcr.io/cirruslabs/flutter:stable AS builder

WORKDIR /app

# pubspec.yaml のみ先にコピーして依存を解決
COPY pubspec.yaml ./

# pubspec.lock を生成しながら依存インストール
RUN flutter pub get

# ソースコード全体をコピー
COPY . .

# web/ ディレクトリが無い場合は作成
RUN [ -f web/index.html ] || flutter create --platforms=web --project-name jprep_crm_mobile .

# Web 向けリリースビルド
RUN flutter build web --release

# ステージ2: nginx で配信
FROM nginx:alpine

# ビルド成果物をコピー
COPY --from=builder /app/build/web /usr/share/nginx/html

# nginx 設定
COPY nginx.conf /etc/nginx/conf.d/default.conf

EXPOSE 80
CMD ["nginx", "-g", "daemon off;"]