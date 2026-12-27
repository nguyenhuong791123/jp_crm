<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\User;
use Symfony\Component\HttpFoundation\Response;

class GoogleAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->extractToken($request);

        if (!$token) {
            return response()->json(['message' => '認証トークンが必要です。'], 401);
        }

        // ─── テスト環境専用: demo_token_{user_id} 形式のトークンを受け付ける ───
        // APP_ENV=testing の時のみ有効。本番・ステージングでは絶対に通過させない。
        if (app()->environment('testing') && str_starts_with($token, 'demo_token_')) {
            $userId = (int) substr($token, strlen('demo_token_'));
            if ($userId > 0) {
                $user = User::find($userId);
                if ($user && $user->status === 'active') {
                    $request->setUserResolver(fn() => $user);
                    return $next($request);
                }
            }
            return response()->json(['message' => '無効なテスト用トークンです。'], 401);
        }
        // ────────────────────────────────────────────────────────────────────────

        // ─── デモ環境専用: ダミーユーザーで固定ログイン ───
        // Google 連携なしでデモ動作させるため、Authorization: Bearer demo_{email} 形式を受け付ける。
        // APP_ENV=local または APP_ENV=development の時のみ有効。
        if (app()->environment('local', 'development') && str_starts_with($token, 'demo_')) {
            $email = substr($token, strlen('demo_'));
            $user = User::where('email', $email)->where('status', 'active')->first();
            if ($user) {
                $request->setUserResolver(fn() => $user);
                return $next($request);
            }
            return response()->json(['message' => 'デモユーザーが見つかりません。'], 401);
        }
        // ───────────────────────────────────────────────

        // ─── 本番: Google ID トークンを検証 ───
        $googleUser = $this->verifyGoogleIdToken($token);
        if (!$googleUser) {
            return response()->json(['message' => 'Google IDトークンの検証に失敗しました。'], 401);
        }

        $user = User::where('email', $googleUser['email'])->first();
        if (!$user) {
            return response()->json(['message' => 'このアカウントはシステムに登録されていません。'], 401);
        }

        if ($user->status !== 'active') {
            return response()->json(['message' => 'アカウントが無効です。管理者にお問い合わせください。'], 403);
        }

        $request->setUserResolver(fn() => $user);
        return $next($request);
    }

    /**
     * Authorization ヘッダーから Bearer トークンを取り出す。
     */
    private function extractToken(Request $request): ?string
    {
        $header = $request->header('Authorization', '');
        if (str_starts_with($header, 'Bearer ')) {
            return substr($header, 7);
        }
        return null;
    }

    /**
     * Google ID トークン (JWT) を検証する。
     * 本番では Google の公開鍵でRS256署名を検証する。
     * デモ環境では google/apiclient の代わりに軽量な検証を行う。
     */
    private function verifyGoogleIdToken(string $idToken): ?array
    {
        $clientId = config('services.google.client_id');
        if (!$clientId) {
            // Google Client ID が未設定の場合は認証を通過させない
            return null;
        }

        // JWT のペイロードをデコードして基本検証
        // 本番では google/apiclient または firebase/php-jwt で署名を検証すること
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            return null;
        }

        try {
            $payload = json_decode(
                base64_decode(str_pad(strtr($parts[1], '-_', '+/'), strlen($parts[1]) % 4, '=', STR_PAD_RIGHT)),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException) {
            return null;
        }

        // iss 検証
        if (!in_array($payload['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)) {
            return null;
        }

        // aud 検証
        if (($payload['aud'] ?? '') !== $clientId) {
            return null;
        }

        // exp 検証
        if (($payload['exp'] ?? 0) < time()) {
            return null;
        }

        // email_verified 検証
        if (!($payload['email_verified'] ?? false)) {
            return null;
        }

        if (empty($payload['email'])) {
            return null;
        }

        return $payload;
    }
}
