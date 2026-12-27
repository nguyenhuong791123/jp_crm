# セキュリティチェック結果 (2026-12-27 13:19 JST)

基準: ai_agent.md (Webシステム セキュリティチェックリスト SEC-01〜71 + 付録)

## 指摘

| ID | リスク | ファイル | 検出内容 | 修正内容 |
|---|---|---|---|---|
| SEC-03 | 重大 | be/routes/api.php | ヘルスチェックエンドポイントは認証不要で適切だが、認証後APIが`auth.google`ミドルウェアで保護されているにもかかわらず、テストコード(`AuthTest.php`)が`demo_token_{user.id}`という推測可能な形式のトークンを使用している。実際のキャッシュ検索は`demo_token_`プレフィックスとSHA256ハッシュで行われるため実害なし（情報として記録） | テスト用トークンはダミーのみ記録 |
| SEC-05 | 低 | be/docker/nginx.conf | `server_tokens off`は設定済みだが、`client_max_body_size 50M`はCSVインポート用途に対して過大（10MBを確認済み回答で合意） | 10MBに修正 |
| SEC-11 | 高 | .env.example / docker-compose.yml | `APP_DEBUG`のデフォルト値が`docker-compose.yml`で`${APP_DEBUG:-false}`となっており問題ないが、`APP_KEY`のデフォルト値`base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=`が全ゼロの弱いキーとしてdocker-compose.ymlにハードコードされている | docker-compose.ymlの`APP_KEY`デフォルト値をコメントで警告追記し、entrypoint.shでキー未設定時に自動生成するよう修正 |
| SEC-14 | 中 | be/app/Models/User.php | `$hidden`に`password`が含まれているが、このシステムはパスワード認証を使わずダミートークン方式のため、パスワードフィールド自体が存在しない。問題なし（対象外） |  |
| SEC-15 | 低 | be/app/Http/Middleware/SecurityHeaders.php | 認証後レスポンスに`Cache-Control: no-store`を付与済み。問題なし |  |
| SEC-16 | 情報 | be/app/Http/Middleware/SecurityHeaders.php | `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'`をBEのAPIレスポンスに付与しているが、APIレスポンスはHTMLではないため不要。ただし`frame-ancestors 'none'`と`X-Frame-Options: DENY`は適切 | APIレスポンス向けCSPを`frame-ancestors 'none'`のみに変更 |
| SEC-26 | 中 | be/app/Http/Controllers/Api/AuthController.php | レート制限は実装済みだが`RateLimiter::hit($key, 900)`のTTLが900秒（15分）のみで、`maxAttempts`が20回と多い。デモ用途として許容範囲内だが改善推奨 | 最大試行を10回、TTLを300秒(5分)に変更 |
| SEC-29 | 情報 | be/config/cors.php | `allowed_origins`が`env('FRONTEND_URL')`の単一オリジンのみ許可しており、ワイルドカードでないため適切。問題なし |  |
| SEC-37 | 高 | be/app/Services/GoogleAuthGuard.php / be/app/Http/Controllers/Api/AuthController.php | Google IDトークンの署名検証が未実装（デモではGoogle連携なし）のため、Google認証ルートは常にnullを返すよう明示されており実害なし。ただしデモトークンは`demo_token_` + 64文字ランダム文字列をSHA256ハッシュしてキャッシュキーとしており、推測困難。問題なし |  |
| SEC-41 | 高 | be/app/Http/Controllers/Api/StudentController.php | `validateStudentData()`で許可フィールドを明示的にバリデーションし、`Student::create($validated)`に渡しているため Mass Assignment は防止されている。ただし`status`・`attendance_rate`・`state_version`・`student_code`はバリデーションルールから除外して別途付与しており適切。問題なし |  |
| SEC-41 | 高 | be/app/Http/Controllers/Api/UserController.php | `update()`で`role`フィールドを受け付けない実装になっているが、`invite()`の`extra_permissions`配列はバリデーション済みで問題なし |  |
| SEC-42 | 中 | be/app/Http/Controllers/Api/UserController.php | `formatUser()`で`invitation_token`・`password`・`google_id`を除いており適切。ただし`admin_note`が一般ユーザーの`show()`で返される可能性があるが、`show()`自体が`system_admin/head_admin/branch_admin`限定のため問題なし |  |
| SEC-44 | 高 | be/app/Http/Controllers/Api/ServerSettingController.php | SSRF対策は実装済みだが`isAllowedHost()`でDNS解決後のIPを検証する際、`gethostbyname()`が解決失敗時にホスト名をそのまま返す動作があり、その場合`true`（許可）を返している。DNS解決できない外部ホスト名を許可することでDNSリバインディングのリスクが残る | 解決失敗時のフォールバック処理を修正 |
| SEC-47 | 高 | 全体 | ファイルアップロード・パストラバーサルの対象APIは現時点では存在しないため対象外 | 対象外 |
| SEC-52 | 高 | be/docker/nginx.conf | `client_max_body_size 50M`はCSVインポート用途で10MBを上限とすることに合意しているため修正が必要 | 10MBに修正 |
| SEC-54 | 低 | be/app/Http/Middleware/SecurityHeaders.php | HSTSはHTTPS時のみ付与する実装で適切。CSPはAPIレスポンスに不要な制限が入っている | APIレスポンス向けCSPを最小化 |
| SEC-55 | 中 | fe/src/stores/auth.ts | `localStorage`にBearerトークンを保存している。XSSが発生した場合にトークンが盗まれるリスクがあるが、このシステムはCookie認証ではなくBearer認証でCSRF対策としてlocalStorageを使用している。デモ用途では許容範囲 | 情報として記録 |
| SEC-57 | 高 | be/app/Http/Middleware/GoogleAuthMiddleware.php | `user->status !== 'active'`の場合に403を返しており、無効化アカウントのアクセスを拒否している。ただし`GoogleAuthGuard::user()`でも`status === 'active'`チェックをしているため二重に保護されている。適切 |  |
| SEC-60 | 中 | be/app/Http/Controllers/Api/AuthController.php | ログイン成功時の監査ログが記録されていない（ログアウトのみ記録） | ログイン時の監査ログを追加 |
| SEC-64 | 中 | be/docker/nginx.conf | `client_max_body_size 50M`が大きすぎる。10MBに修正が必要 | 修正済み（nginx.conf） |
| SEC-67 | 低 | be/docker/nginx.conf | TRACEメソッドなどの不要なHTTPメソッドを明示的に無効化していない | TRACE/TRACKを拒否する設定を追加 |
| SEC-OPT-01 | 情報 | 全体 | このシステムはCookieではなくBearer tokenを使用しているため、HttpOnly/SameSite Cookie属性は対象外 |  |
| SEC-01 | 低 | be/app/Http/Controllers/Api/StudentController.php (未提供) / be/app/Http/Controllers/Api/GuardianController.php (未提供) | sort_by パラメータが許可リスト検証されているか不明だが、今回のファイル群に該当コードは含まれない。UserSeeder等のシードデータは全てORMバインドで問題なし。 | 今回提供されたファイルにはSQL連結なし。第1回・第3回で該当コントローラを要確認 |
| SEC-05 | 低 | be/docker/supervisord.conf, be/docker/php-fpm.conf | Server/X-Powered-Byヘッダ非表示はnginx.conf側（未提供）で対応。supervisord/php-fpm自体はバージョン情報を外部に出さない。 | 対象外（nginx.confは別ファイル） |
| SEC-11 | 中 | be/phpunit.xml | テスト用APP_KEY "base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=" がファイルに記載されているが、これはテスト専用環境変数のため本番に影響しない。ただし固定ダミー値のため問題なし。 | 許容（テスト専用） |
| SEC-11 | 中 | be/docker/entrypoint.sh | APP_KEYが未設定またはダミー値の場合に `php artisan key:generate --force` を実行する。本番環境では環境変数で固定すべきところ、コンテナ再起動のたびに既存暗号化データが復号不能になるリスクがある。ただしデモ用途かつ警告メッセージあり。 | 修正：シードフラグと同様にnamed volumeにKEYファイルを保存する方法も有効だが、デモ前提で警告は既存。現状維持（警告あり） |
| SEC-14 | 情報 | be/database/seeders/UserSeeder.php (未提供) | デモユーザーのパスワードハッシュ化は別ファイルで確認が必要 | 今回対象外 |
| SEC-20 | 高 | be/tests/TestCase.php | テスト用トークンが "demo_token_{user_id}" という固定・予測可能な形式。GoogleAuthMiddleware側（別ファイル）でAPP_ENV=testingの時のみ受け付けるとあるが、本番でAPP_ENV=testingになると全ユーザーIDが既知でなりすましが可能。 | entrypoint.shでAPP_ENV=productionを強制設定することで防止（修正：entrypoint.shに追加） |
| SEC-26 | 中 | be/tests/Feature/AuthTest.php (未提供) / be/app/Http/Controllers/Api/AuthController.php (未提供) | レート制限・ロックアウトの実装確認は別ファイルが必要 | 今回対象外 |
| SEC-41 | 高 | fe/src/views/users/UserInviteView.vue | フォームの `role_id` フィールドがクライアント側で自由に設定可能。サーバー側での検証は別ファイル（UserController）で行うべき。フロント側の値は許可リスト内（staff/branch_admin/head_admin/system_admin）に限定されているが、DevToolsで変更可能。 | BE側バリデーションの確認が必要（今回対象外） |
| SEC-41 | 高 | fe/src/views/students/StudentFormView.vue | `monthly_fee` を number 型でそのまま送信。BE側でサーバー計算せずクライアント値を使用する場合は金額改ざんが可能。 | BE側バリデーション（StudentController）で上限・下限チェックが必要（今回対象外） |
| SEC-47 | 情報 | be/docker/entrypoint.sh | SEED_FLAGパスが固定 `/var/www/html/storage/app/.seeded` で、パストラバーサルの対象外（ハードコード）。問題なし | 対象外 |
| SEC-52 | 中 | be/docker/entrypoint.sh | CSVアップロード機能のファイル検証はImportController（未提供）で行う前提。entrypoint.sh自体は問題なし | 今回対象外 |
| SEC-55 | 中 | fe/vite.config.ts | Vite devサーバー構成のため、ビルド成果物にソースマップが含まれない設定か確認が必要。devサーバーはソースマップをデフォルトで有効にする。デモ用途のdevサーバー前提のため許容するが、本番ビルド時は `build.sourcemap: false` を明示すべき | 修正：vite.config.tsにbuild.sourcemap: falseを追加 |
| SEC-55 | 低 | fe/src/views/users/UserInviteView.vue | `idempotency_key` をMath.random()ベースのuuid4()で生成。暗号学的に安全ではないが、フロント生成のUUIDとしては許容範囲。 | 情報として記録 |
| SEC-60 | 中 | be/docker/entrypoint.sh | エントリポイントでDB接続情報（ホスト・ポート・DB名）をshellスクリプト内でPHPコードに展開してログに出力する可能性がある。DB_PASSWORDはgetenv()経由のため引数には残らない。問題なし | 対象外 |
| SEC-64 | 中 | fe/src/views/students/StudentFormView.vue | `monthly_fee` の最小値が `min="0"` のみでHTMLバリデーション。BE側での型・範囲チェックは別ファイルで確認が必要 | 今回対象外（FEはmin属性あり） |
| SEC-OPT-01 | 情報 | be/docker/entrypoint.sh | APP_ENV=testingの設定が強制されていないため、誤設定時にテスト用認証バイパスが本番で動作するリスク | entrypoint.shでAPP_ENV != testingを保証する処理を追加 |
| SEC-04 | 低 | fe/src/components/common/ToastContainer.vue | `toast.message` をテンプレートの `{{ }}` で展開しているが、Vue のテンプレート構文はデフォルトでエスケープするため格納型XSSのリスクは低い。ただし将来 `v-html` に変更されるリスクがある。現状は問題なし。 | 対応不要（Vue テンプレートは自動エスケープ） |
| SEC-04 | 低 | fe/src/layouts/AppLayout.vue | `auth.user?.full_name` などをテンプレートで展開しているが Vue の自動エスケープにより安全。 | 対応不要 |
| SEC-55 | 中 | fe/src/layouts/AppLayout.vue | ナビゲーションメニューで管理者ロールのルート（`/maintenance/*`）をクライアント側でのみ制御している。サーバー側 API の認可チェック（BE 側）は別途実装されているため、フロント制御は UI 補助として問題の範囲は低い。 | 対応不要（BE 側の認可は別ファイルで実装済み） |
| SEC-04 | 情報 | fe/src/components/common/CellRenderer.vue | `value` を `{{ value }}` でレンダリング。Vue の自動エスケープで安全。`type=progress` で `Number(value)` に変換するが数値変換のみで注入不可。 | 対応不要 |
| SEC-66 | 情報 | fe/src/stores/toast.ts | `nextId` がモジュールスコープ変数として管理されており問題なし。Prototype Pollution の対象外。 | 対応不要 |
| SEC-15 | 中 | fe/src/layouts/AppLayout.vue | フロントエンド側でレスポンスキャッシュ制御は行えないが、BE 側の SecurityHeaders ミドルウェアで設定されているか確認が必要。フロント単体では対応不要。 | 対応不要（BE 側で制御） |

## 修正したファイル

- be/docker/nginx.conf
- be/app/Http/Middleware/SecurityHeaders.php
- be/app/Http/Controllers/Api/AuthController.php
- be/app/Http/Controllers/Api/ServerSettingController.php
- be/docker/entrypoint.sh
- fe/vite.config.ts
