<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use App\Http\Response\ApiResponse;
use App\Models\AuditLog;

class JwtAuthenticate
{
    public function handle(Request $request, Closure $next)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            if (!$user) {
                return ApiResponse::error('認証が必要です', 401);
            }
            if (!$user->is_active) {
                return ApiResponse::error('アカウントが無効です', 401);
            }
            auth()->setUser($user);
        } catch (JWTException $e) {
            return ApiResponse::error('認証トークンが無効です', 401);
        }
        return $next($request);
    }
}