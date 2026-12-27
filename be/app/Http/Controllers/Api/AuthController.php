<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // Google IDトークンでログイン
    public function googleLogin(Request $request)
    {
        $request->validate([
            'id_token' => 'required|string',
        ]);

        $ip = $request->ip();
        $key = 'login_' . $ip;

        if (RateLimiter::tooManyAttempts($key, 20)) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'RATE_LIMITED', 'message' => 'ログイン試行回数の上限を超えました。しばらく待ってください'],
            ], 429);
        }

        $user = auth('api')->user();

        if (!$user) {
            RateLimiter::hit($key, 900);
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'AUTH_FAILED', 'message' => '認証に失敗しました'],
            ], 401);
        }

        RateLimiter::clear($key);

        $user->update(['last_login_at' => now()]);

        AuditLog::create([
            'user_id' => $user->id,
            'user_name' => $user->full_name,
            'action' => 'LOGIN',
            'target_type' => 'User',
            'target_id' => $user->id,
            'target_label' => $user->full_name,
            'ip_address' => $request->ip(),
            'user_agent' => substr($request->userAgent() ?? '', 0, 500),
            'created_at' => now(),
        ]);

        return response()->json([
            'status' => 'ok',
            'data' => $this->formatUser($user),
        ]);
    }

    // デモログイン
    public function demoLogin(Request $request)
    {
        $request->validate([
            'role' => 'required|string|in:system_admin,head_admin,branch_admin,staff',
        ]);

        $roleMap = [
            'system_admin' => 'システム管理者',
            'head_admin' => '本部管理者',
            'branch_admin' => '校舎管理者',
            'staff' => '教室スタッフ',
        ];

        $user = User::where('role', $request->role)
            ->where('status', 'active')
            ->first();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'USER_NOT_FOUND', 'message' => 'デモユーザーが見つかりません'],
            ], 404);
        }

        $user->update(['last_login_at' => now()]);

        // デモトークン発行
        $token = 'demo_token_' . $user->id;

        return response()->json([
            'status' => 'ok',
            'data' => [
                'token' => $token,
                'user' => $this->formatUser($user),
            ],
        ]);
    }

    public function logout(Request $request)
    {
        AuditLog::create([
            'user_id' => auth('api')->id(),
            'user_name' => auth('api')->user()->full_name ?? '',
            'action' => 'LOGOUT',
            'target_type' => 'User',
            'target_id' => auth('api')->id(),
            'target_label' => auth('api')->user()->full_name ?? '',
            'ip_address' => $request->ip(),
            'user_agent' => substr($request->userAgent() ?? '', 0, 500),
            'created_at' => now(),
        ]);

        return response()->json(['status' => 'ok']);
    }

    public function me(Request $request)
    {
        return response()->json([
            'status' => 'ok',
            'data' => $this->formatUser(auth('api')->user()),
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'user_code' => $user->user_code,
            'full_name' => $user->full_name,
            'full_name_kana' => $user->full_name_kana,
            'email' => $user->email,
            'role' => $user->role,
            'branch_id' => $user->branch_id,
            'job_title' => $user->job_title,
            'status' => $user->status,
            'mfa_enabled' => $user->mfa_enabled,
            'notify_email' => $user->notify_email,
            'notify_in_app' => $user->notify_in_app,
            'locale' => $user->locale,
            'timezone' => $user->timezone,
            'avatar_url' => $user->avatar_url,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
        ];
    }
}