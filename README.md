# J PREP 新CRMシステム

英語塾 J PREP 向けの顧客関係管理（CRM）システムです。

## 構成

| サービス | 説明 |
|---------|------|
| `fe` | React + TypeScript + Tailwind CSS フロントエンド |
| `be` | Laravel 11 + PostgreSQL バックエンド API |
| `mobile` | Flutter Web モバイルアプリ |
| `db` | PostgreSQL 16 データベース |
| `minio` | MinIO S3 互換ファイルストレージ |
| `mailpit` | 開発用メールサーバー |

## 起動方法

```bash
# リポジトリをクローン
git clone <repo-url>
cd jp_crm

# 環境変数ファイルを作成 (必要に応じて編集)
cp .env.example .env

# 起動
docker compose up -d

# ログ確認
docker compose logs -f
```

## アクセス先

| 画面 | URL |
|------|-----|
| フロントエンド | http://localhost:3000 |
| モバイル | http://localhost:5174 |
| バックエンド API | http://localhost:8000/api |
| MinIO コンソール | http://localhost:9001 |
| Mailpit | http://localhost:8025 |

## ポート変更方法

`.env` ファイルでポートを変更できます：

```bash
FE_PORT=3001       # フロントエンド (既定: 3000)
BE_PORT=8080       # バックエンド API (既定: 8000)
MOBILE_PORT=5175   # モバイル (既定: 5174)
```

## デモアカウント

ログイン画面の「デモアカウント」ボタンからロールを選んでログインできます。

| ロール | メールアドレス | パスワード |
|--------|--------------|-----------|
| システム管理者 | admin@jprep.co.jp | Demo1234! |
| 本部管理者 | hq@jprep.co.jp | Demo1234! |
| 校舎管理者 | campus@jprep.co.jp | Demo1234! |
| スタッフ | staff@jprep.co.jp | Demo1234! |
