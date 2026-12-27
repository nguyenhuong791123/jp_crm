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

<!-- answers: [{"stage": "review", "question": "バックエンドのDBはMySQLとPostgreSQLのどちらを使いますか？", "answer": "MySQL 8.x"}, {"stage": "review", "question": "Amazon SES連携はデモでも実際に送信しますか？", "answer": "MailtrapなどダミーSMTPでスタブ化する"}, {"stage": "review", "question": "JWTの署名方式はHS256（共通鍵）とRS256（公開鍵ペア）のどちらを使いますか？", "answer": "RS256（公開鍵ペア・よりセキュア）"}, {"stage": "review", "question": "LINE・チャット等の問い合わせ履歴連携はデモでどう扱いますか？", "answer": "デモではスコープ外としてUIのみ表示（ダミーデータ）"}, {"stage": "review", "question": "モバイルアプリのビルドはDockerに含めますか？", "answer": "Webアプリのみ（FE+BE）をDockerで動かし、モバイルは別途ビルド手順書で案内"}, {"stage": "review", "question": "AWS Secrets ManagerはデモEnvironmentでも使いますか？", "answer": "デモでは.envファイルで代替する"}, {"stage": "review", "question": "ロール権限（RBAC）の粒度はどこまでデモで実装しますか？", "answer": "教室スタッフ・校舎管理者・本部管理者・システム管理者の4ロールで画面レベルのアクセス制御のみ"}, {"stage": "review", "question": "非同期処理（インポート・メール送信）のキューバックエンドは何を使いますか？", "answer": "databaseドライバ（追加サービス不要）"}] -->
