<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 15;

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:254',
            'password' => 'required|string|min:1|max:128',
        ]);

        $email = $request->email;
        $rateLimitKey = 'login:' . $email . ':' . $request->ip();

        // レート制限チェック
        if (RateLimiter::tooManyAttempts($rateLimitKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            return response()->json([
                'status' => 'error',
                'error' => [
                    'code' => 'RATE_LIMITED',
                    'message' => "ログイン試行回数が上限に達しました。{$seconds}秒後に再試行してください。"
                ]
            ], 429);
        }

        $user = User::where('email', $email)->first();

        // ユーザー列挙防止: 存在しない場合もハッシュ比較を行う
        $password = $user ? $user->password : '$2y$12$dummyhashfortiminguniformity00000000000000000000';

        if (!$user || !Hash::check($request->password, $password)) {
            RateLimiter::hit($rateLimitKey, self::LOCKOUT_MINUTES * 60);

            AuditLog::create([
                'user_id' => $user?->id,
                'user_name' => $email,
                'user_role' => 'unknown',
                'action' => 'LOGIN_FAILED',
                'target_table' => 'users',
                'target_id' => null,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'description' => 'ログイン失敗',
            ]);

            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'INVALID_CREDENTIALS', 'message' => 'メールアドレスまたはパスワードが正しくありません']
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'ACCOUNT_DISABLED', 'message' => 'このアカウントは無効です']
            ], 401);
        }

        RateLimiter::clear($rateLimitKey);

        // 新しいトークンを生成 (セッション固定攻撃防止)
        $token = JWTAuth::fromUser($user);

        $user->update(['last_login_at' => now()]);

        AuditLog::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_role' => $user->role,
            'action' => 'LOGIN',
            'target_table' => 'users',
            'target_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'description' => 'ログイン成功',
        ]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'token' => $token,
                'token_type' => 'bearer',
                'expires_in' => config('jwt.ttl') * 60,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
            ]
        ]);
    }

    public function logout(Request $request)
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
        } catch (\Exception $e) {
            // トークンが既に無効でも続行
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()?->name ?? '',
            'user_role' => auth()->user()?->role ?? '',
            'action' => 'LOGOUT',
            'target_table' => 'users',
            'target_id' => auth()->id(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'description' => 'ログアウト',
        ]);

        return response()->json(['status' => 'success', 'data' => ['message' => 'ログアウトしました']]);
    }

    public function me(Request $request)
    {
        $user = auth()->user();
        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'campus_id' => $user->campus_id,
            ]
        ]);
    }

    public function refresh(Request $request)
    {
        try {
            $token = JWTAuth::refresh(JWTAuth::getToken());
            return response()->json([
                'status' => 'success',
                'data' => [
                    'token' => $token,
                    'token_type' => 'bearer',
                    'expires_in' => config('jwt.ttl') * 60,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'TOKEN_INVALID', 'message' => 'トークンを更新できません']
            ], 401);
        }
    }
}