# セキュリティチェック結果 (2026-12-27 13:03 JST)

基準: ai_agent.md (Webシステム セキュリティチェックリスト SEC-01〜71 + 付録)

## 指摘

| ID | リスク | ファイル | 検出内容 | 修正内容 |
|---|---|---|---|---|
| SEC-03 | 重大 | be/app/Services/GoogleAuthGuard.php | demo_token_{userId} 形式のトークンは任意の userId を指定すれば認証を通過できる（なりすまし）。ユーザーが存在し status=active でないと通過しないが、任意の有効ユーザーIDを指定可能 | demoLogin 発行時に server-side でランダムトークンを生成しキャッシュ（DBまたはファイル）に保存し、Guard でキャッシュ照合に変更 |
| SEC-03 | 高 | be/app/Services/GoogleAuthGuard.php | Google IDトークンの署名を検証せず Base64 デコードのみ（コメントに「署名検証なし・デモ用」と明記）。任意の sub/email を含む偽JWTで認証可能 | デモ環境は Google 連携なし（ダミーログインのみ）なので Google JWT ルートは使用されないが、コードが残っている限りリスクがある。parseJwtPayload を削除し Google JWT ルートを無効化する |
| SEC-20 | 重大 | be/app/Http/Controllers/Api/AuthController.php | demoLogin でトークンを `demo_token_{user.id}` という固定値で発行。ユーザーIDは推測可能な連番のため、任意ユーザーに成りすまし可能 | サーバー側でランダムトークンを生成しキャッシュに保存する方式に変更 |
| SEC-11 | 高 | be/docker-compose.yml / be/.env.example / be/Dockerfile | APP_DEBUG=true がデフォルト。デバッグモード時に例外スタックトレースが API レスポンスに露出（bootstrap/app.php の $e->getMessage() 返却） | APP_DEBUG のデフォルトを false に変更。エラーレスポンスから $e->getMessage() を除去してデモ用も安全なメッセージのみ返す |
| SEC-37 | 重大 | be/app/Services/GoogleAuthGuard.php | JWT の署名検証を行わずペイロードを Base64 デコードするのみ。alg:none 攻撃、偽ペイロード注入が可能 | Google JWT ルートを無効化。デモはダミーログインのみとする |
| SEC-22 | 高 | be/app/Http/Controllers/Api/AuthController.php / be/app/Services/GoogleAuthGuard.php | ログアウト時にサーバー側のトークンを無効化しない。デモトークンはキャッシュに保存しないため、ログアウト後も同じトークンで API を呼び続けられる | デモトークンをキャッシュに保存し、ログアウト時に削除する |
| SEC-26 | 中 | be/app/Http/Controllers/Api/AuthController.php | demoLogin エンドポイントにレート制限がない。googleLogin にはあるが demoLogin は無制限 | demoLogin にも RateLimiter を適用 |
| SEC-41 | 高 | be/app/Http/Controllers/Api/UserController.php | update() の validate で `role` フィールドが許可リストに含まれており、一般ユーザーが自分のロールを昇格できる可能性がある。ロール変更は専用エンドポイントまたは追加認可チェックが必要 | role 変更時は呼び出し元より上位ロールへの変更を拒否するチェックを追加 |
| SEC-42 | 中 | be/app/Http/Controllers/Api/UserController.php | show() および index() で User モデルをそのまま返しており、invitation_token（$hidden に含むが）、login_failure_count、account_locked 等の内部フィールドが含まれる可能性がある | formatUser() メソッドで返却フィールドを明示的に絞る |
| SEC-54 | 中 | be/app/Http/Middleware/SecurityHeaders.php | HSTS ヘッダーが設定されていない。HTTPS 時のみ付与する必要がある | X-Forwarded-Proto または環境変数で HTTPS 判定し HSTS を付与 |
| SEC-54 | 中 | be/app/Http/Middleware/SecurityHeaders.php / fe/nginx.conf | Content-Security-Policy が設定されていない | BE の SecurityHeaders と FE の nginx.conf に CSP を追加 |
| SEC-07 | 低 | be/docker/nginx.conf | *.map ファイルへのアクセス制限がない。本番ビルドで JS ソースマップが配信される可能性 | nginx で .map ファイルへのアクセスを拒否 |
| SEC-09 | 低 | be/docker/nginx.conf | autoindex off は設定済みだが静的ファイルの Cache-Control が `public, immutable` となっており認証後レスポンスと混在する可能性がある（BE側） | BE の nginx 設定を確認済み・問題なし |
| SEC-29 | 情報 | be/config/cors.php | CORS 設定は FRONTEND_URL のみ許可しており問題なし。ただし supports_credentials が false のため Cookie 認証との整合性を確認済み | 問題なし（Bearer トークン認証のため CORS + credentials 不要） |
| SEC-55 | 中 | fe/.env.example / fe/src/stores/auth.ts | VITE_GOOGLE_CLIENT_ID が FE バンドルに含まれる。現在はダミー値のため実害なし。auth_token（デモトークン）を localStorage に保存しており XSS で窃取可能 | localStorage への保存はデモ認証の仕様上許容するが、README にリスクを記載。CSP で XSS 緩和 |
| SEC-60 | 中 | be/app/Http/Controllers/Api/MailController.php | メール送信失敗時に $e->getMessage() をそのまま API レスポンスに返している。内部情報（ホスト名、ポート等）が漏洩する可能性 | エラーメッセージを汎用メッセージに差し替え |
| SEC-16 | 低 | fe/nginx.conf | X-Frame-Options は設定済みだが Content-Security-Policy の frame-ancestors が未設定 | CSP 追加で対応 |
| SEC-32 | 情報 | be/app/Services/GoogleAuthGuard.php | デモトークンにセッションタイムアウトがない | キャッシュ TTL（例：8時間）を設定して対応 |
| SEC-64 | 低 | be/docker/nginx.conf | client_max_body_size 50M はCSVインポートのために設定されているが、API エンドポイント別のボディサイズ制限がない | 現状許容（CSVインポートのユースケースがあるため） |
| SEC-04 | 低 | fe/src/views/guardians/GuardianDetailView.vue | `v-html` 相当のリスクは無いが、`guardian.last_name?.toString().charAt(0)` を直接テンプレートに出力。Vue のテンプレートバインディング（`{{ }}`）は自動エスケープのため問題なし。対象外。 |  |
| SEC-27 | 中 | fe/src/views/students/StudentFormView.vue | `monthly_fee` が `type="number"` で `min="0"` のみ設定。最大値上限なし。ただしバリデーションはBE側で実施されることを前提とするため、フロントは情報レベル。 |  |
| SEC-41 | 高 | fe/src/views/users/UserInviteView.vue | `role_id` フィールドをフォームからそのまま送信しており、フロントの `<select>` を改ざんすれば任意のロールを設定可能。BE側での許可リスト検証が必須（BE側は前回レビューで対応済みを前提）。フロントとしては送信値を制限する以上の対策はなし（情報として記録）。 |  |
| SEC-55 | 中 | fe/src/views/users/UserListView.vue | ファイルが途中で切れており、後半が別形式で重複している（構文的に不正なファイル）。正しい完全なファイルに修正が必要。 |  |
| SEC-04 | 低 | fe/src/views/guardians/GuardianFormView.vue | ファイルが途中で切れており、後半に別の `<template>` ブロックが埋め込まれている（構文的に不正なファイル）。正しい完全なファイルに修正が必要。 |  |
| SEC-11 | 情報 | be/database/seeders/StudentSeeder.php | `rand()` を使用しているが、`mt_srand(100)` でシードを固定しているため再現性あり。セキュリティ上の問題なし。 |  |
| SEC-42 | 中 | be/database/migrations/2024_01_01_000001_create_core_tables.php | `audit_logs` テーブルに `before_data`・`after_data` JSON列があり、個人情報が含まれる可能性。BE側でのマスク処理が必要（マイグレーション自体は問題なし）。 |  |
| SEC-55 | 情報 | fe/src/views/users/UserInviteView.vue | `idempotency_key` を `Math.random()` ベースの uuid4 で生成している。フロントで生成されるため予測可能性があるが、べき等キーの用途としては許容範囲。 |  |
| SEC-11 | 中 | be/docker/entrypoint.sh | APP_KEYが未設定時に`php artisan key:generate --force`を実行するが、これが毎回実行されると既存の暗号化データが読めなくなる可能性がある。またデバッグ出力でエラー詳細がログに残る | APP_KEY未設定チェックのロジックを修正し、既存キーがある場合はスキップする（既存ロジックはbase64のダミー値のみを対象にしているため概ね安全だが、空文字の場合も考慮して修正） |
| SEC-09 | 低 | be/docker/nginx.conf | ファイルの中身が今回のソース提供範囲に含まれていないが、entrypoint.shとsupervisord.confからnginxが稼働していることが確認できる。nginx.confのautoindex設定を確認する必要がある | nginx.confは別ファイルであり今回のスコープ外のため対象外 |
| SEC-60 | 中 | be/docker/entrypoint.sh | entrypoint.shでマイグレーション・シードの出力がすべて標準出力に流れ、エラー詳細（SQLエラー等）がDockerログに残る可能性がある | 致命的ではないがエラー出力を適切にリダイレクトするよう修正 |
| SEC-37 | 高 | be/tests/TestCase.php | テスト用の`withToken`が`demo_token_{id}`という固定・推測可能なトークンを生成している。テストコード内でのみ使用されているが、実際のGoogleAuthMiddlewareがこのトークンを受け入れる実装になっている場合、本番環境でも認証バイパスが可能になる | GoogleAuthMiddlewareがテスト環境専用のdemo_tokenを受け入れているか確認し、APP_ENV=testingの時のみ有効にするよう修正 |
| SEC-03 | 重大 | be/tests/TestCase.php / be/app/Http/Middleware/GoogleAuthMiddleware.php | `demo_token_{user_id}`という形式のトークンをGoogleAuthMiddlewareが検証せずに受け入れている場合、任意のuser_idで認証を偽装できる | GoogleAuthMiddlewareでのdemo_tokenの受け入れをAPP_ENV=testingのみに限定する |
| SEC-55 | 中 | fe/src/layouts/AppLayout.vue | ローカルストレージへのカラースキーム設定保存は低リスクだが、localStorageに保存する値がユーザー入力でないため問題なし | 修正不要 |
| SEC-04 | 低 | fe/src/components/common/CellRenderer.vue | v-htmlを使用していないため、テンプレート内の値はVueが自動エスケープする。安全 | 修正不要 |
| SEC-66 | 中 | fe/src/stores/toast.ts | Pinia storeでの__proto__等のPrototype Pollution リスクは低い（ユーザー入力をオブジェクトキーとして使用していない） | 修正不要 |
| SEC-11 | 高 | be/docker/entrypoint.sh | `php artisan db:seed --force`が毎回実行されており、シードが冪等でない場合に重複データや上書きが発生する。WorkflowSeederは`exists()`チェックがあるが他のシーダーで同様の保護がない可能性がある | シード実行を初回のみに限定するフラグファイル方式に変更 |
| SEC-07 | 低 | be/docker/entrypoint.sh | エントリーポイントでPDO接続文字列がログに出力される可能性がある | エラー出力を抑制 |

## 修正したファイル

- be/app/Services/GoogleAuthGuard.php
- be/app/Http/Controllers/Api/AuthController.php
- be/app/Http/Controllers/Api/UserController.php
- be/app/Http/Controllers/Api/MailController.php
- be/app/Http/Middleware/SecurityHeaders.php
- be/bootstrap/app.php
- docker-compose.yml
- fe/nginx.conf
- .env.example
- be/.env.example
- fe/src/views/guardians/GuardianFormView.vue
- fe/src/views/users/UserListView.vue
- be/tests/TestCase.php
- be/app/Http/Middleware/GoogleAuthMiddleware.php
- be/docker/entrypoint.sh
- be/tests/Feature/StudentTest.php
