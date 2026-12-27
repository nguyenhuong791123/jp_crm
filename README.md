# J PREP 新CRMシステム

学習塾向け顧客関係管理（CRM）システムです。

## 構成

| サービス | 説明 |
|---------|------|
| `fe` | Vue 3 + TypeScript + Bootstrap 5 フロントエンド |
| `be` | Laravel 12 + PostgreSQL 16 バックエンド API |
| `db` | PostgreSQL 16 データベース |
| `mailpit` | 開発用メールサーバー |

## 起動方法

```bash
# リポジトリをクローン
git clone <repo-url>
cd jprep_crm

# 環境変数ファイルを作成 (必要に応じて編集)
cp .env.example .env

# 起動 (初回は DB 初期化・マイグレーション・シードが自動実行されます)
docker compose up -d

# ログ確認
docker compose logs -f be
docker compose logs -f fe
```

### ⚠️ 再起動時に DB が起動しない場合

以下のコマンドで **ボリュームごと削除** してから再起動してください（データはすべてリセットされます）。

```bash
docker compose down -v
docker compose up -d
```

## アクセス先

| 画面 | URL |
|------|-----|
| フロントエンド | http://localhost:3000 |
| バックエンド API | http://localhost:8080/api |
| Mailpit（メール確認） | http://localhost:8025 |

## ポート変更方法

`.env` ファイルでポートを変更できます：

```bash
FE_PORT=3001         # フロントエンド（既定: 3000）
BE_PORT=8081         # バックエンド API（既定: 8080）
MAILPIT_UI_PORT=8026 # Mailpit UI（既定: 8025）
```

## デモアカウント

ログイン画面のロールボタンをクリックするだけでログインできます。

| ロール | 説明 |
|--------|------|
| システム管理者 | 全機能にアクセスできます |
| 本部管理者 | 全校舎を管理できます |
| 校舎管理者 | 担当校舎を管理できます |
| 教室スタッフ | 生徒・保護者を閲覧できます |

## 主な機能

- ダッシュボード（KPI・グラフ・アラート）
- 在籍生徒管理（一覧・詳細・登録・編集・ステータス変更）
- 保護者管理（一覧・詳細・登録・編集・同意管理）
- ユーザー管理（招待・RBAC・停止・削除）
- メンテナンス（ワークフロー・業務フロー・選択肢・サーバー設定）
- 監査ログ（主要操作の記録）
- 開発用メール確認（Mailpit）

## モバイルアプリ（Flutter）

モバイルアプリは Flutter（Dart）で実装します。ローカルビルド手順：

```bash
# Flutter SDK のインストール（https://flutter.dev/docs/get-started/install）
flutter --version  # 3.x 以上を確認

# モバイルアプリのビルド
cd mb
flutter pub get
flutter run -d chrome  # Web で動作確認する場合
```
