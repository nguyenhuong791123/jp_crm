<?php

namespace App\Services;

use Illuminate\Auth\GuardHelpers;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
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

        // デモモード: demo_token_* の場合はキャッシュからユーザーを引く
        if (str_starts_with($token, 'demo_token_')) {
            $cacheKey = 'demo_token:' . hash('sha256', $token);
            $userId = Cache::get($cacheKey);
            if (!$userId) {
                return null;
            }
            $user = User::find($userId);
            if ($user && $user->status === 'active') {
                $this->resolvedUser = $user;
            }
            return $this->resolvedUser;
        }

        // Google IDトークン: デモ環境では Google 連携なし（ダミーログインのみ）
        // 実際の Google JWT 署名検証は未実装のため、このルートは常に null を返す
        Log::warning('Google IDトークン認証は未実装です。デモログインを使用してください。');
        return null;
    }

    protected function getTokenFromRequest(): ?string
    {
        $header = $this->request->header('Authorization', '');
        if (str_starts_with($header, 'Bearer ')) {
            return substr($header, 7);
        }
        return null;
    }

    public function validate(array $credentials = []): bool
    {
        return false;
    }
}
