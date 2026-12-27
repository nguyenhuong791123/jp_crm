<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GoogleAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth('api')->user();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'UNAUTHENTICATED', 'message' => '認証が必要です'],
            ], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'ACCOUNT_SUSPENDED', 'message' => 'アカウントが停止されています'],
            ], 403);
        }

        return $next($request);
    }
}