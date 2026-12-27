# 確認事項と回答 (Deploy Demo)

- **レビュー・修正**: バックエンドのDBはMySQLとPostgreSQLのどちらを使いますか？
  - 回答: MySQL 8.x
- **レビュー・修正**: Amazon SES連携はデモでも実際に送信しますか？
  - 回答: MailtrapなどダミーSMTPでスタブ化する
- **レビュー・修正**: JWTの署名方式はHS256（共通鍵）とRS256（公開鍵ペア）のどちらを使いますか？
  - 回答: RS256（公開鍵ペア・よりセキュア）
- **レビュー・修正**: LINE・チャット等の問い合わせ履歴連携はデモでどう扱いますか？
  - 回答: デモではスコープ外としてUIのみ表示（ダミーデータ）
- **レビュー・修正**: モバイルアプリのビルドはDockerに含めますか？
  - 回答: Webアプリのみ（FE+BE）をDockerで動かし、モバイルは別途ビルド手順書で案内
- **レビュー・修正**: AWS Secrets ManagerはデモEnvironmentでも使いますか？
  - 回答: デモでは.envファイルで代替する
- **レビュー・修正**: ロール権限（RBAC）の粒度はどこまでデモで実装しますか？
  - 回答: 教室スタッフ・校舎管理者・本部管理者・システム管理者の4ロールで画面レベルのアクセス制御のみ
- **レビュー・修正**: 非同期処理（インポート・メール送信）のキューバックエンドは何を使いますか？
  - 回答: databaseドライバ（追加サービス不要）
- **ソースコードの生成**: 認証はGoogleAuthと指定されていますが、確認済み回答でJWT RS256を使用する前提です。GoogleAuthはOIDCプロバイダとして使い、バックエンドでRS256のJWTを発行する構成でよいですか？それともGoogle JWTをそのままBearerトークンとして使いますか？
  - 回答: GoogleのIDトークン（JWT）をそのままAPIのBearerトークンとして使う
- **ソースコードの生成**: 技術スタックにDBはPostgreSQLと記載されていますが、確認済み回答はMySQL 8.xです。どちらが正しいですか？
  - 回答: PostgreSQL（技術スタック記載を優先）
- **ソースコードの生成**: インフラはOn-premise（技術スタック）とAWS（プロジェクト情報）で食い違っています。デモ環境はどちらを前提にしますか？
  - 回答: Docker Composeのみで完結するローカル/オンプレ前提
- **ソースコードの生成**: モバイルアプリのフレームワークはFlutterとReact Nativeのどちらを使いますか？（手順書に記載するため）
  - 回答: Flutter（Dart）
- **ソースコードの生成**: フロントエンド（Vue.js）のUIコンポーネントライブラリは何を使いますか？
  - 回答: Vuetify 3
- **ソースコードの生成**: Laravelのバージョンは何を使いますか？
  - 回答: Laravel 11（PHP 8.2以上）
- **ソースコードの生成**: デモで月謝請求管理の「請求書PDF生成」機能は実装しますか？
  - 回答: ダミーデータ表示のみ（PDF生成なし）
- **ソースコードの生成**: カスタム項目管理（EAVまたはJSONカラム方式）はデモで実装しますか？
  - 回答: デモではスコープ外としてUIのみ表示（ダミー）

<!-- answers: [{"stage": "review", "question": "バックエンドのDBはMySQLとPostgreSQLのどちらを使いますか？", "answer": "MySQL 8.x"}, {"stage": "review", "question": "Amazon SES連携はデモでも実際に送信しますか？", "answer": "MailtrapなどダミーSMTPでスタブ化する"}, {"stage": "review", "question": "JWTの署名方式はHS256（共通鍵）とRS256（公開鍵ペア）のどちらを使いますか？", "answer": "RS256（公開鍵ペア・よりセキュア）"}, {"stage": "review", "question": "LINE・チャット等の問い合わせ履歴連携はデモでどう扱いますか？", "answer": "デモではスコープ外としてUIのみ表示（ダミーデータ）"}, {"stage": "review", "question": "モバイルアプリのビルドはDockerに含めますか？", "answer": "Webアプリのみ（FE+BE）をDockerで動かし、モバイルは別途ビルド手順書で案内"}, {"stage": "review", "question": "AWS Secrets ManagerはデモEnvironmentでも使いますか？", "answer": "デモでは.envファイルで代替する"}, {"stage": "review", "question": "ロール権限（RBAC）の粒度はどこまでデモで実装しますか？", "answer": "教室スタッフ・校舎管理者・本部管理者・システム管理者の4ロールで画面レベルのアクセス制御のみ"}, {"stage": "review", "question": "非同期処理（インポート・メール送信）のキューバックエンドは何を使いますか？", "answer": "databaseドライバ（追加サービス不要）"}, {"stage": "generate", "question": "認証はGoogleAuthと指定されていますが、確認済み回答でJWT RS256を使用する前提です。GoogleAuthはOIDCプロバイダとして使い、バックエンドでRS256のJWTを発行する構成でよいですか？それともGoogle JWTをそのままBearerトークンとして使いますか？", "answer": "GoogleのIDトークン（JWT）をそのままAPIのBearerトークンとして使う"}, {"stage": "generate", "question": "技術スタックにDBはPostgreSQLと記載されていますが、確認済み回答はMySQL 8.xです。どちらが正しいですか？", "answer": "PostgreSQL（技術スタック記載を優先）"}, {"stage": "generate", "question": "インフラはOn-premise（技術スタック）とAWS（プロジェクト情報）で食い違っています。デモ環境はどちらを前提にしますか？", "answer": "Docker Composeのみで完結するローカル/オンプレ前提"}, {"stage": "generate", "question": "モバイルアプリのフレームワークはFlutterとReact Nativeのどちらを使いますか？（手順書に記載するため）", "answer": "Flutter（Dart）"}, {"stage": "generate", "question": "フロントエンド（Vue.js）のUIコンポーネントライブラリは何を使いますか？", "answer": "Vuetify 3"}, {"stage": "generate", "question": "Laravelのバージョンは何を使いますか？", "answer": "Laravel 11（PHP 8.2以上）"}, {"stage": "generate", "question": "デモで月謝請求管理の「請求書PDF生成」機能は実装しますか？", "answer": "ダミーデータ表示のみ（PDF生成なし）"}, {"stage": "generate", "question": "カスタム項目管理（EAVまたはJSONカラム方式）はデモで実装しますか？", "answer": "デモではスコープ外としてUIのみ表示（ダミー）"}] -->
