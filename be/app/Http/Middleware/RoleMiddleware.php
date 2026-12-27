<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = auth('api')->user();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'UNAUTHENTICATED', 'message' => '認証が必要です'],
            ], 401);
        }

        if (!in_array($user->role, $roles)) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'FORBIDDEN', 'message' => '権限がありません'],
            ], 403);
        }

        return $next($request);
    }
}