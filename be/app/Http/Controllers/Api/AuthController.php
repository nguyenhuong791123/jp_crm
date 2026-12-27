<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // Google IDトークンでログイン（デモ環境では無効）
    public function googleLogin(Request $request)
    {
        return response()->json([
            'status' => 'error',
            'error' => ['code' => 'NOT_IMPLEMENTED', 'message' => 'Google認証はデモ環境では無効です。デモログインを使用してください'],
        ], 501);
    }

    // デモログイン
    public function demoLogin(Request $request)
    {
        $request->validate([
            'role' => 'required|string|in:system_admin,head_admin,branch_admin,staff',
        ]);

        $ip = $request->ip();
        $key = 'demo_login_' . $ip;

        // レート制限: 5分間に10回まで（デモアカウントが恒久ロックにならないよう一時制限）
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $seconds = RateLimiter::availableIn($key);
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'RATE_LIMITED', 'message' => "ログイン試行回数の上限を超えました。{$seconds}秒後に再試行してください"],
            ], 429);
        }

        $user = User::where('role', $request->role)
            ->where('status', 'active')
            ->first();

        if (!$user) {
            // 失敗時にカウントアップ（TTL: 300秒 = 5分）
            RateLimiter::hit($key, 300);
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'USER_NOT_FOUND', 'message' => 'デモユーザーが見つかりません'],
            ], 404);
        }

        RateLimiter::clear($key);

        // ランダムなデモトークンを生成し、キャッシュに保存する（TTL: 8時間）
        $rawToken = 'demo_token_' . Str::random(64);
        $cacheKey = 'demo_token:' . hash('sha256', $rawToken);
        Cache::put($cacheKey, $user->id, now()->addHours(8));

        $user->update(['last_login_at' => now()]);

        // ログイン成功を監査ログに記録
        AuditLog::create([
            'user_id' => $user->id,
            'user_name' => $user->full_name ?? '',
            'action' => 'LOGIN',
            'target_type' => 'User',
            'target_id' => $user->id,
            'target_label' => $user->full_name ?? '',
            'ip_address' => $request->ip(),
            'user_agent' => substr($request->userAgent() ?? '', 0, 500),
            'created_at' => now(),
        ]);

        return response()->json([
            'status' => 'ok',
            'data' => [
                'token' => $rawToken,
                'user' => $this->formatUser($user),
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $user = auth('api')->user();

        // サーバー側のトークンを無効化
        $header = $request->header('Authorization', '');
        if (str_starts_with($header, 'Bearer ')) {
            $rawToken = substr($header, 7);
            if (str_starts_with($rawToken, 'demo_token_')) {
                $cacheKey = 'demo_token:' . hash('sha256', $rawToken);
                Cache::forget($cacheKey);
            }
        }

        if ($user) {
            AuditLog::create([
                'user_id' => $user->id,
                'user_name' => $user->full_name ?? '',
                'action' => 'LOGOUT',
                'target_type' => 'User',
                'target_id' => $user->id,
                'target_label' => $user->full_name ?? '',
                'ip_address' => $request->ip(),
                'user_agent' => substr($request->userAgent() ?? '', 0, 500),
                'created_at' => now(),
            ]);
        }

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
