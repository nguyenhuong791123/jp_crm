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

        // デモトークン（demo_token_* 形式）はキャッシュ経由で GoogleAuthGuard が処理する
        // ここでは auth('api')->user() の結果だけを見る
        $user = auth('api')->user();

        if (!$user) {
            return response()->json(['message' => '認証トークンが無効です。'], 401);
        }

        if ($user->status !== 'active') {
            return response()->json(['message' => 'アカウントが無効です。管理者にお問い合わせください。'], 403);
        }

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
}
