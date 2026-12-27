# J PREP 新CRMシステム

学習塾向け顧客関係管理（CRM）システムです。

## 構成

| サービス | 説明 |
|---------|------|
| `fe` | React + TypeScript + Tailwind CSS フロントエンド |
| `be` | Laravel 12 + MySQL 8 バックエンド API |
| `mobile` | Flutter Web モバイルアプリ |
| `db` | MySQL 8.0 データベース |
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
```

### ⚠️ 再起動時に DB が起動しない場合

以下のエラーが出た場合は、既存のボリュームに不完全なデータが残っています。

```
--initialize specified but the data directory has files in it. Aborting.
```

以下のコマンドで **ボリュームごと削除**してから再起動してください（データはすべてリセットされます）。

```bash
docker compose down -v
docker compose up -d
```

## アクセス先

| 画面 | URL |
|------|-----|
| フロントエンド | http://localhost:3000 |
| モバイル | http://localhost:5174 |
| バックエンド API | http://localhost:8000/api |
| Mailpit (メール確認) | http://localhost:8025 |

## ポート変更方法

`.env` ファイルでポートを変更できます：

```bash
FE_PORT=3001       # フロントエンド (既定: 3000)
BE_PORT=8080       # バックエンド API (既定: 8000)
MOBILE_PORT=5175   # モバイル (既定: 5174)
```

## デモアカウント

ログイン画面の「デモアカウント」ボタンからロールを選んでワンクリックログインできます。

| ロール | メールアドレス | パスワード |
|--------|--------------|-----------|
| システム管理者 | admin@jprep.co.jp | Demo1234! |
| 本部管理者 | hq@jprep.co.jp | Demo1234! |
| 校舎管理者 | campus@jprep.co.jp | Demo1234! |
| スタッフ | staff@jprep.co.jp | Demo1234! |

## 主な機能

- ダッシュボード（KPI・グラフ・アラート）
- 生徒管理（一覧・詳細・登録・編集・ステータス変更）
- 受講契約管理（登録・承認フロー）
- 問い合わせ管理（タイムライン・ステータス管理）
- 出欠管理・時間割管理
- 成績管理
- 月謝請求管理
- 講師管理・校舎管理
- ユーザー管理（RBAC）
- メンテナンス（業務フロー・ワークフロー・選択肢・サーバー設定）
- 監査ログ
