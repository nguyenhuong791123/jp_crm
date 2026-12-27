<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Response\ApiResponse;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_MINUTES = 15;

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return ApiResponse::error('メールアドレスまたはパスワードが正しくありません', 401);
        }

        if ($user->isLocked()) {
            return ApiResponse::error('アカウントが一時的にロックされています。しばらくしてからお試しください。', 429);
        }

        if (!Hash::check($request->password, $user->password)) {
            $user->increment('login_attempts');
            if ($user->login_attempts >= self::MAX_ATTEMPTS) {
                $user->update(['locked_until' => now()->addMinutes(self::LOCK_MINUTES)]);
                AuditLog::record('account_locked', 'users', $user->id);
                return ApiResponse::error('ログイン失敗回数が上限に達しました。15分後に再試行してください。', 429);
            }
            return ApiResponse::error('メールアドレスまたはパスワードが正しくありません', 401);
        }

        if (!$user->is_active) {
            return ApiResponse::error('アカウントが無効です', 401);
        }

        $user->update(['login_attempts' => 0, 'locked_until' => null]);
        $token = JWTAuth::fromUser($user);
        AuditLog::record('login', 'users', $user->id);

        return ApiResponse::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'campus' => $user->campus,
            ],
        ]);
    }

    public function demoLogin(Request $request)
    {
        $request->validate(['role' => 'required|string']);

        $roleMap = [
            'system_admin' => 'admin@jprep.co.jp',
            'hq_admin' => 'hq@jprep.co.jp',
            'campus_admin' => 'campus@jprep.co.jp',
            'staff' => 'staff@jprep.co.jp',
        ];

        $email = $roleMap[$request->role] ?? null;
        if (!$email) {
            return ApiResponse::error('無効なロールです', 400);
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return ApiResponse::error('デモアカウントが見つかりません。シードが完了していることを確認してください。', 404);
        }

        $token = JWTAuth::fromUser($user);
        AuditLog::record('demo_login', 'users', $user->id);

        return ApiResponse::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'campus' => $user->campus,
            ],
        ]);
    }

    public function logout()
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
            AuditLog::record('logout', 'users', auth()->id());
        } catch (\Exception $e) {
            // ignore
        }
        return ApiResponse::success(null, 'ログアウトしました');
    }

    public function me()
    {
        $user = auth()->user();
        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'campus' => $user->campus,
        ]);
    }

    public function refresh()
    {
        try {
            $token = JWTAuth::refresh(JWTAuth::getToken());
            return ApiResponse::success(['token' => $token]);
        } catch (\Exception $e) {
            return ApiResponse::error('トークンの更新に失敗しました', 401);
        }
    }
}
