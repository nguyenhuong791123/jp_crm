# セキュリティチェック結果 (2026-12-27 03:00 JST)

基準: ai_agent.md (Webシステム セキュリティチェックリスト SEC-01〜71 + 付録)

## 指摘

| ID | リスク | ファイル | 検出内容 | 修正内容 |
|---|---|---|---|---|
| SEC-02 | 重大 | be/app/Http/Controllers/AttendanceController.php, BillingController.php, EnrollmentController.php, GradeController.php, InquiryController.php, InstructorController.php, LessonScheduleController.php, ReenrollController.php, StudentController.php | update/destroy/changeStatus 等の各エンドポイントで、パス内の {id} に対して「ログイン中ユーザーがそのリソースを操作できるか」のロールベース認可チェックが不十分。staff ロールが他人の出欠・請求・成績等を削除・更新できる | 各コントローラ |
| SEC-02 | 高 | be/routes/api.php | /api/users, /api/audit-logs はコントローラ内で認可しているが、ミドルウェアレベルの role チェックが無い。UserController は authorizeAdmin() を手動で呼ぶ方式のため、将来メソッド追加時に漏れるリスクがある | ルート定義で role ミドルウェアを適用する |
| SEC-02 | 高 | be/app/Http/Controllers/BillingController.php | changeStatus() で新ステータスの許可リスト検証がない。任意のステータス文字列（例: 'paid'）を直接 DB に書き込める | 許可ステータス・遷移マップで検証を追加 |
| SEC-02 | 高 | be/app/Http/Controllers/InquiryController.php | changeStatus() で新ステータスの許可リスト検証がない | 許可リストで検証を追加 |
| SEC-02 | 高 | be/app/Http/Controllers/ReenrollController.php | changeStatus() でステータスの許可リスト検証とロール検証がない（staff が hq_approved に遷移できる） | 許可遷移マップとロール検証を追加 |
| SEC-03 | 重大 | be/routes/api.php | /api/health/live と /api/health/ready はミドルウェア外で公開しており問題ないが、/api/mail/status が auth.jwt 配下にあるものの、認証なしで到達できる経路がないか確認済み → 問題なし。ただし HealthController は /health/live も二重登録されている（withRouting の health オプションと routes/api.php の両方）→ 情報のみ |  |
| SEC-05 | 中 | be/docker/nginx.conf | server_tokens off は設定済み。X-Powered-By は PHP-FPM 経由で露出する可能性がある | php-fpm.conf / php.ini で expose_php = Off を設定する |
| SEC-11 | 高 | be/bootstrap/app.php | 例外ハンドラで $e->getMessage() をそのまま API レスポンスの error フィールドに返している。本番で APP_DEBUG=false でも Laravel の内部例外メッセージ（SQL 文・ファイルパス等）が漏洩する恐れがある | 本番環境では汎用メッセージに差し替える |
| SEC-11 | 中 | docker-compose.yml | APP_DEBUG のデフォルト値が true になっている | デフォルトを false に変更する |
| SEC-14 | 高 | be/app/Http/Controllers/UserController.php | store/update でパスワードを Hash::make でハッシュ化している（OK）。しかし show() が User モデルをそのまま返しており、password ハッシュが含まれる可能性がある | User モデルの $hidden に password を含めるか、レスポンスで select を絞る |
| SEC-14 | 高 | be/database/seeders/UserSeeder.php | デモパスワード 'Demo1234!' は Hash::make で保存されており平文保存なし（OK） |  |
| SEC-15 | 低 | be/app/Http/Middleware/JsonResponse.php | Cache-Control: no-store を全 API レスポンスに付与しており対応済み |  |
| SEC-16 | 低 | be/app/Http/Middleware/JsonResponse.php, be/docker/nginx.conf | X-Frame-Options: DENY は付与済み。fe/nginx.conf・mb/nginx.conf には Content-Security-Policy が未設定 | FE/MB の nginx に CSP ヘッダを追加する |
| SEC-17 | 対象外 | 全体 | JWT Bearer トークン認証のため CSRF トークンは不要。ただし Cookie 認証は使用していないことを確認済み |  |
| SEC-20 | 対象外 | be/config/jwt.php | JWT は JWTAuth::fromUser() でランダム生成（jti クレームを含む）。ユーザーごとの固定値ではない |  |
| SEC-21 | 対象外 | 全体 | Cookie 認証は使用しておらず JWT Bearer トークンのため Secure 属性の Cookie は不適用 |  |
| SEC-22 | 中 | be/app/Http/Controllers/Auth/AuthController.php | logout() は JWTAuth::invalidate() でサーバー側ブラックリストに登録している（JWT_BLACKLIST_ENABLED=true）。ただし config/jwt.php の blacklist_enabled が env() 任せで、環境変数が未設定の場合 true になる点は OK |  |
| SEC-24 | 高 | be/routes/api.php | /api/options の POST/PUT/DELETE（選択肢マスタ変更）、/api/workflows、/api/business-flows の store/update/destroy に role ミドルウェアが無い。一般スタッフがマスタを書き換えられる | 管理者ロールのみに制限する |
| SEC-26 | 中 | be/app/Http/Controllers/Auth/AuthController.php | ログイン失敗のロックアウトは実装済み（5回失敗で15分ロック）。ただし demoLogin() にはレート制限が一切ない。デモログインを連打してもロックされない | demoLogin にも throttle を適用する |
| SEC-27 | 高 | be/app/Http/Controllers/AttendanceController.php | update() で $request->except() した値を fill() でそのまま適用しており、status・alert_flag・alert_message 等をクライアントから自由に書き換えられる | 更新可能フィールドを許可リスト（only()）で絞る |
| SEC-27 | 高 | be/app/Http/Controllers/BillingController.php | update() で $request->except(['invoice_no', 'state_version', '_method']) をそのまま fill() に渡しており、paid_amount・unpaid_amount・status・approver_id 等を直接書き換えられる（Mass Assignment） | 更新可能フィールドを許可リストで絞る |
| SEC-27 | 高 | be/app/Http/Controllers/InquiryController.php | update() で fill($request->except(...)) を使用 | 許可リスト方式に変更する |
| SEC-27 | 高 | be/app/Http/Controllers/ReenrollController.php | update() で fill($request->except(...)) を使用 | 許可リスト方式に変更する |
| SEC-27 | 高 | be/app/Http/Controllers/StudentController.php | update() で fill($request->except(...)) 。status・student_id 以外すべてのフィールドを上書き可能 | 許可リストで絞る |
| SEC-27 | 高 | be/app/Http/Controllers/EnrollmentController.php | update() で fill($request->except(...)) 。status・approver 系フィールドを直接書き換えられる | 許可リストで絞る |
| SEC-27 | 高 | be/app/Http/Controllers/GradeController.php | update() で fill($request->except(...)) | 許可リストで絞る |
| SEC-27 | 高 | be/app/Http/Controllers/InstructorController.php | update() で fill($request->except(...)) | 許可リストで絞る |
| SEC-27 | 高 | be/app/Http/Controllers/LessonScheduleController.php | update() で fill($request->except(...)) | 許可リストで絞る |
| SEC-27 | 高 | be/app/Http/Controllers/ClassroomController.php | update() で fill($request->except(...)) | 許可リストで絞る |
| SEC-29 | 情報 | be/docker/nginx.conf | CORS ヘッダの設定なし。FE は nginx リバースプロキシ経由の相対パスアクセスのため CORS 不要（同一オリジン）。BE コンテナのポートを直接公開しているため（8000）、BE に直接リクエストを送る場合に CORS 未設定であることを把握しておく。デモ用途のため現状維持とし、本番では BE ポートを外部公開しないこと |  |
| SEC-31 | 低 | be/app/Http/Middleware/JsonResponse.php | X-Content-Type-Options: nosniff は設定済み |  |
| SEC-36 | 低 | be/app/Http/Controllers/Auth/AuthController.php | ユーザーが存在しない場合と、パスワード誤りの場合で同一メッセージを返しているが、isLocked() チェックはユーザー存在確認後に行うため、ロックされているユーザーへの問い合わせで 429 が返り、存在確認ができる。軽微だが改善推奨 | 存在しない場合もダミーハッシュ比較を行うことでタイミング差を最小化 |
| SEC-41 | 高 | 複数コントローラ | SEC-27 と同内容。fill($request->except(...)) によるMass Assignment。role・is_active・approver_id 等の機密フィールドを更新できる | 許可リスト方式（only()）に変更 |
| SEC-42 | 高 | be/app/Http/Controllers/UserController.php | show() がモデルをそのまま返す場合、password ハッシュが含まれる恐れ | $hidden 設定または明示的な項目選択 |
| SEC-42 | 中 | be/app/Http/Controllers/InstructorController.php | show() がモデルをそのまま返し、bank_account（口座情報）・emergency_contact_phone 等の機密情報が全ロールに返る | ロール別に返却フィールドを絞ることを推奨（デモ用途のため現状を維持しつつコメントで注記） |
| SEC-54 | 中 | fe/nginx.conf, mb/nginx.conf | Content-Security-Policy ヘッダが未設定 | 適切な CSP を追加する |
| SEC-54 | 情報 | fe/nginx.conf, mb/nginx.conf | HSTS は HTTP 環境（localhost）では不要。HTTPS 時のみ付与するよう注記（nginx 側では X-Forwarded-Proto で分岐できないため cloudflared 側で付与するか、コメントで案内する） |  |
| SEC-55 | 中 | fe/src/pages/LoginPage.tsx | デモログインボタンのメールアドレス (admin@jprep.local, hanako@jprep.local) がハードコードされているが、これらはシードに存在しない（シードは admin@jprep.co.jp 等）。デモログインが機能しない。さらに AuthContext の login() が res.data.access_token を参照しているが、BE レスポンスは data.token であるため、ログイン後トークンが取得できない | BE のレスポンス構造に合わせて修正する（token キーを参照）。デモアカウントのメールとパスワードをシードに合わせる |
| SEC-60 | 中 | be/app/Http/Controllers/MailController.php | send() のエラー時に $e->getMessage() をそのままレスポンスに含めている（内部情報漏洩の恐れ） | 本番では汎用メッセージを返す |
| SEC-60 | 中 | be/app/Http/Controllers/ServerSettingController.php | test() のエラー時に $e->getMessage() をそのまま返している | 同上 |
| SEC-64 | 中 | be/docker/nginx.conf | client_max_body_size 50M はファイルアップロードを考慮したサイズ。JSON API のみのエンドポイントには過大。現状デモ用途のため現状維持とする |  |
| SEC-07 | 低 | fe/nginx.conf | ソースマップ (*.js.map) の配信制限が未設定 | mb/nginx.conf と同様に .js.map を 404 返却するよう設定する |
| SEC-09 | 低 | fe/nginx.conf | autoindex の明示的な off 設定がない（デフォルトは off だが明示する） | autoindex off を追加する |
| SEC-11 | 中 | .env.example (ルート) | APP_DEBUG=true がデフォルト値になっている | false に変更する |
| SEC-55 | 中 | be/.env.example | APP_DEBUG=true がデフォルト値。本番環境への誤適用リスク | false に変更し、開発時のみ true にする旨コメントを追加する |
| SEC-OPT-01 | 対象外 | 全体 | JWT Bearer トークン認証のため Cookie の HttpOnly/SameSite は不適用 |  |
| SEC-OPT-02 | 対象外 | 全体 | 同上 |  |
| SEC-11 | 低 | be/docker/start.sh | DBパスワードがシェルスクリプトの引数としてPDOに渡されており、ps等でプロセス引数から漏洩する可能性がある。phpコマンドライン引数にパスワードが含まれる | PHPスクリプトを別ファイルに切り出し、環境変数から読み込む形に変更 |
| SEC-07 | 低 | be/docker/start.sh | DB接続確認スクリプトでパスワードが環境変数展開されシェル引数に現れる（psコマンドで見える） | 別途PHPファイルで接続確認するよう修正 |
| SEC-01 | 情報 | be/database/seeders/ClassroomSeeder.php | ファイルに構文エラー（firstOrCreateの引数が不正に重複）があり、シードが失敗する可能性がある | 修正（機能影響なし） |
| SEC-05 | 情報 | be/docker/start.sh | nginxをstart.shで直接起動しており、バージョン情報はnginx.confで制御されるが、start.shは問題なし | nginx.confのserver_tokens設定は1回目で確認・対応済み想定 |
| SEC-11 | 低 | be/database/seeders/ClassroomSeeder.php | ファイルの構文が壊れており（firstOrCreate呼び出しが途中で途切れ、別のデータ配列が混入）、起動時のシードでエラーになる | 修正 |
| SEC-04 | 情報 | mb/lib/screens/notifications_screen.dart | `notification.link` をサーバーから受け取った値のまま `context.go()` に渡しており、go_router の内部パスのみを受け付ける設計だが、`http://` 等で始まる外部URLが混入した場合に `url_launcher` 等で開かれるリスクがある。現状 go_router は内部ルーティングのみで外部URLは例外になるため実害は限定的だが、許可パスの検証を追加する | notification.link を内部パス（`/`始まり）のみ許可するよう修正 |
| SEC-27 | 低 | mb/lib/screens/inquiry/inquiry_form_screen.dart | `status` フィールドを固定値 `'open'` でサーバーに送っているが、`_status` 変数（初期値 `'未対応'`）が使われておらず、フロント側で不要なステータス変数が存在する。実害はないがコードの意図が不明確 | 未使用変数 `_status` を削除 |
| SEC-55 | 情報 | mb/lib/screens/student/student_list_screen.dart | `import '../../../lib/core/api_client.dart';` という存在しないパスへの重複importがあり、ビルドが失敗する可能性がある | 重複importを削除 |
| SEC-48 | 低 | mb/lib/screens/notifications_screen.dart | `notification.link` にサーバーから受け取った任意のパスをそのまま `context.go()` に渡しており、`/` で始まらない値や外部URLが来た場合に予期しない動作になりうる | 内部パス（`/`始まり）のみ許可するバリデーションを追加 |

## 修正したファイル

- mb/nginx.conf
- mb/lib/screens/attendance/attendance_form_screen.dart
- mb/lib/screens/student/student_list_screen.dart
- mb/lib/screens/notifications_screen.dart
- mb/lib/screens/inquiry/inquiry_form_screen.dart
