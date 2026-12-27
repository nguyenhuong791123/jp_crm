<?php

namespace App\Services;

use Illuminate\Auth\GuardHelpers;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Http\Request;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\JWK;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GoogleAuthGuard implements Guard
{
    use GuardHelpers;

    protected Request $request;
    protected ?User $user = null;

    public function __construct(UserProvider $provider, Request $request)
    {
        $this->provider = $provider;
        $this->request = $request;
    }

    public function user(): ?User
    {
        if ($this->user !== null) {
            return $this->user;
        }

        $token = $this->getTokenFromRequest();
        if (!$token) {
            return null;
        }

        // デモモード: demo_token_* の場合はデモユーザーを返す
        if (str_starts_with($token, 'demo_token_')) {
            $userId = str_replace('demo_token_', '', $token);
            $this->user = User::find($userId);
            return $this->user;
        }

        try {
            $payload = $this->verifyGoogleToken($token);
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
                $this->user = $user;
            }
        } catch (\Throwable $e) {
            Log::warning('Google token verification failed: ' . $e->getMessage());
            return null;
        }

        return $this->user;
    }

    protected function getTokenFromRequest(): ?string
    {
        $header = $this->request->header('Authorization', '');
        if (str_starts_with($header, 'Bearer ')) {
            return substr($header, 7);
        }
        return null;
    }

    protected function verifyGoogleToken(string $token): ?array
    {
        // デモ環境: JWTを簡易検証（本番ではGoogle公開鍵で検証）
        $clientId = config('services.google.client_id');
        
        // Google公開鍵キャッシュ
        $keys = Cache::remember('google_jwks', 3600, function () {
            try {
                $response = file_get_contents('https://www.googleapis.com/oauth2/v3/certs');
                return json_decode($response, true);
            } catch (\Throwable $e) {
                return null;
            }
        });

        if (!$keys) {
            // オフライン時: デモ用にペイロードを取得
            $parts = explode('.', $token);
            if (count($parts) !== 3) return null;
            $payload = json_decode(base64_decode(str_pad(strtr($parts[1], '-_', '+/'), strlen($parts[1]) % 4 ? strlen($parts[1]) + 4 - strlen($parts[1]) % 4 : strlen($parts[1]), '=', STR_PAD_RIGHT)), true);
            return $payload;
        }

        $jwkSet = JWK::parseKeySet($keys);
        $decoded = (array) JWT::decode($token, $jwkSet);
        
        if (isset($decoded['aud']) && $decoded['aud'] !== $clientId) {
            return null;
        }

        return $decoded;
    }

    public function validate(array $credentials = []): bool
    {
        return false;
    }
}