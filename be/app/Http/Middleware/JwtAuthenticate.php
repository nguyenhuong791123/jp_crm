<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

class JwtAuthenticate
{
    public function handle(Request $request, Closure $next)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            if (!$user) {
                return response()->json([
                    'status' => 'error',
                    'error' => ['code' => 'UNAUTHORIZED', 'message' => '認証が必要です']
                ], 401);
            }

            // アカウントの有効性チェック
            if (!$user->is_active) {
                return response()->json([
                    'status' => 'error',
                    'error' => ['code' => 'ACCOUNT_DISABLED', 'message' => 'アカウントが無効です']
                ], 401);
            }

            auth()->setUser($user);
        } catch (TokenExpiredException $e) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'TOKEN_EXPIRED', 'message' => 'トークンの有効期限が切れました']
            ], 401);
        } catch (TokenInvalidException $e) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'TOKEN_INVALID', 'message' => '無効なトークンです']
            ], 401);
        } catch (JWTException $e) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'TOKEN_MISSING', 'message' => '認証トークンが見つかりません']
            ], 401);
        }

        return $next($request);
    }
}