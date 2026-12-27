<?php

namespace App\Services;

use Illuminate\Auth\GuardHelpers;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class GoogleAuthGuard implements Guard
{
    use GuardHelpers;

    protected Request $request;
    protected ?User $resolvedUser = null;
    protected bool $resolved = false;

    public function __construct(UserProvider $provider, Request $request)
    {
        $this->provider = $provider;
        $this->request = $request;
    }

    public function user(): ?User
    {
        if ($this->resolved) {
            return $this->resolvedUser;
        }
        $this->resolved = true;

        $token = $this->getTokenFromRequest();
        if (!$token) {
            return null;
        }

        // デモモード: demo_token_* の場合はデモユーザーを返す
        if (str_starts_with($token, 'demo_token_')) {
            $userId = (int) str_replace('demo_token_', '', $token);
            $this->resolvedUser = User::find($userId);
            return $this->resolvedUser;
        }

        // Google IDトークン検証（デモ環境では簡易パース）
        try {
            $payload = $this->parseJwtPayload($token);
            if (!$payload) {
                return null;
            }

            $googleId = $payload['sub'] ?? null;
            $email = $payload['email'] ?? null;

            if (!$googleId || !$email) {
                return null;
            }

            $user = User::where('google_id', $googleId)
                ->orWhere('email', $email)
                ->first();

            if ($user && $user->status === 'active') {
                if (!$user->google_id) {
                    $user->update(['google_id' => $googleId]);
                }
                $this->resolvedUser = $user;
            }
        } catch (\Throwable $e) {
            Log::warning('トークン検証失敗: ' . $e->getMessage());
            return null;
        }

        return $this->resolvedUser;
    }

    protected function getTokenFromRequest(): ?string
    {
        $header = $this->request->header('Authorization', '');
        if (str_starts_with($header, 'Bearer ')) {
            return substr($header, 7);
        }
        return null;
    }

    /**
     * JWTのペイロード部分をBase64デコードして返す（署名検証なし・デモ用）
     */
    protected function parseJwtPayload(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        $payload = $parts[1];
        // Base64URLをBase64に変換
        $payload = strtr($payload, '-_', '+/');
        // パディング追加
        $remainder = strlen($payload) % 4;
        if ($remainder !== 0) {
            $payload .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode($payload, true);
        if ($decoded === false) {
            return null;
        }

        return json_decode($decoded, true);
    }

    public function validate(array $credentials = []): bool
    {
        return false;
    }
}
