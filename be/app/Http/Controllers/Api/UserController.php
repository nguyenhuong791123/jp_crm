<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeRoles(['system_admin', 'head_admin', 'branch_admin']);

        $q = User::query();

        if ($search = $request->get('search')) {
            $q->where(function ($q) use ($search) {
                $q->where('last_name_kanji', 'like', "%{$search}%")
                    ->orWhere('first_name_kanji', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('user_code', 'like', "%{$search}%");
            });
        }

        if ($status = $request->get('status')) $q->where('status', $status);
        if ($role = $request->get('role')) $q->where('role', $role);
        if ($branch = $request->get('branch_id')) $q->where('branch_id', $branch);
        if ($mfa = $request->get('mfa_enabled')) $q->where('mfa_enabled', $mfa === 'true');

        if ($invitedFrom = $request->get('invited_from')) {
            $q->where('invited_at', '>=', $invitedFrom);
        }
        if ($invitedTo = $request->get('invited_to')) {
            $q->where('invited_at', '<=', $invitedTo);
        }

        $sortBy = in_array($request->get('sort_by'), ['user_code', 'last_name_kanji', 'email', 'invited_at', 'last_login_at', 'created_at'])
            ? $request->get('sort_by') : 'created_at';
        $sortDir = $request->get('sort_dir', 'desc') === 'asc' ? 'asc' : 'desc';
        $q->orderBy($sortBy, $sortDir);

        $perPage = min((int) $request->get('per_page', 20), 100);
        $users = $q->paginate($perPage);

        return response()->json([
            'status' => 'ok',
            'data' => $users->map(fn($u) => $this->formatUser($u))->values(),
            'meta' => [
                'total' => $users->total(),
                'per_page' => $users->perPage(),
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
            ],
        ]);
    }

    public function invite(Request $request)
    {
        $this->authorizeRoles(['system_admin', 'head_admin']);

        $validated = $request->validate([
            'last_name_kanji' => 'required|string|max:20',
            'first_name_kanji' => 'required|string|max:20',
            'last_name_kana' => 'required|string|max:30|regex:/^[ァ-ヶー　]+$/u',
            'first_name_kana' => 'required|string|max:30|regex:/^[ァ-ヶー　]+$/u',
            'email' => 'required|email:rfc|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'branch_id' => 'required|string',
            'job_title' => 'nullable|string|max:50',
            'department' => 'nullable|string|max:50',
            'role_id' => 'required|string|in:system_admin,head_admin,branch_admin,staff',
            'extra_permissions' => 'nullable|array',
            'invite_timing' => 'required|in:now,scheduled',
            'invite_scheduled_at' => 'nullable|date|after:now',
            'invite_message' => 'nullable|string|max:200',
            'notify_email' => 'boolean',
            'notify_in_app' => 'boolean',
            'locale' => 'required|in:ja,en',
            'timezone' => 'required|string',
            'admin_note' => 'nullable|string|max:500',
            'idempotency_key' => 'required|uuid',
        ]);

        // べき等チェック
        if (User::where('email', $validated['email'])->exists()) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'DUPLICATE_EMAIL', 'message' => 'このメールアドレスはすでに登録されています'],
            ], 409);
        }

        // ロール昇格チェック: 自分より上位ロールは付与不可
        $currentUserRole = auth('api')->user()->role;
        $roleHierarchy = ['staff' => 1, 'branch_admin' => 2, 'head_admin' => 3, 'system_admin' => 4];
        $currentLevel = $roleHierarchy[$currentUserRole] ?? 0;
        $newLevel = $roleHierarchy[$validated['role_id']] ?? 0;

        if ($newLevel > $currentLevel) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'FORBIDDEN', 'message' => '自分より上位のロールを付与することはできません'],
            ], 403);
        }

        $token = Str::random(64);
        $userCode = 'USR-' . str_pad(User::max('id') + 1, 5, '0', STR_PAD_LEFT);

        $user = User::create([
            'user_code' => $userCode,
            'last_name_kanji' => $validated['last_name_kanji'],
            'first_name_kanji' => $validated['first_name_kanji'],
            'last_name_kana' => $validated['last_name_kana'],
            'first_name_kana' => $validated['first_name_kana'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'branch_id' => $validated['branch_id'],
            'job_title' => $validated['job_title'] ?? null,
            'department' => $validated['department'] ?? null,
            'role' => $validated['role_id'],
            'extra_permissions' => $validated['extra_permissions'] ?? [],
            'notify_email' => $validated['notify_email'] ?? true,
            'notify_in_app' => $validated['notify_in_app'] ?? true,
            'locale' => $validated['locale'],
            'timezone' => $validated['timezone'],
            'admin_note' => $validated['admin_note'] ?? null,
            'status' => 'invited',
            'mfa_enabled' => false,
            'invitation_token' => hash('sha256', $token),
            'invited_at' => now(),
            'invited_by' => auth('api')->id(),
            'invitation_expires_at' => now()->addHours(72),
            'state_version' => 1,
        ]);

        $this->audit('INVITE', 'User', $user->id, $user->full_name, null, $this->formatUser($user));

        return response()->json([
            'status' => 'ok',
            'data' => $this->formatUser($user),
            'evidence' => ['user_id' => $user->id],
            'state_version' => $user->state_version,
        ], 201);
    }

    public function show(int $id)
    {
        $this->authorizeRoles(['system_admin', 'head_admin', 'branch_admin']);

        $user = User::findOrFail($id);
        $auditLogs = AuditLog::where('target_type', 'User')
            ->where('target_id', $id)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return response()->json([
            'status' => 'ok',
            'data' => array_merge($this->formatUser($user), ['audit_logs' => $auditLogs]),
            'state_version' => $user->state_version,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $this->authorizeRoles(['system_admin', 'head_admin']);

        $user = User::findOrFail($id);

        $request->validate(['state_version' => 'required|integer']);

        if ((int) $request->state_version !== $user->state_version) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'CONFLICT', 'message' => '他のユーザーが先に更新しています。最新情報を再読み込みしてください'],
            ], 409);
        }

        $validated = $request->validate([
            'last_name_kanji' => 'sometimes|string|max:20',
            'first_name_kanji' => 'sometimes|string|max:20',
            'last_name_kana' => 'sometimes|string|max:30',
            'first_name_kana' => 'sometimes|string|max:30',
            'phone' => 'nullable|string|max:20',
            'branch_id' => 'sometimes|string',
            'job_title' => 'nullable|string|max:50',
            'department' => 'nullable|string|max:50',
            'notify_email' => 'boolean',
            'notify_in_app' => 'boolean',
            'locale' => 'sometimes|in:ja,en',
            'timezone' => 'sometimes|string',
            'admin_note' => 'nullable|string|max:500',
        ]);

        // role フィールドは update() で受け付けない（ロール変更は専用フローで行う）

        $before = $this->formatUser($user);
        $validated['state_version'] = $user->state_version + 1;
        $user->update($validated);

        $this->audit('UPDATE', 'User', $user->id, $user->full_name, $before, $this->formatUser($user->fresh()));

        return response()->json([
            'status' => 'ok',
            'data' => $this->formatUser($user->fresh()),
            'state_version' => $user->fresh()->state_version,
        ]);
    }

    public function suspend(Request $request, int $id)
    {
        $this->authorizeRoles(['system_admin']);

        $user = User::findOrFail($id);
        $request->validate(['state_version' => 'required|integer']);

        if ((int) $request->state_version !== $user->state_version) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'CONFLICT', 'message' => '競合が発生しました'],
            ], 409);
        }

        // 最終管理者は停止不可
        if ($user->role === 'system_admin') {
            $adminCount = User::where('role', 'system_admin')->where('status', 'active')->count();
            if ($adminCount <= 1) {
                return response()->json([
                    'status' => 'error',
                    'error' => ['code' => 'LAST_ADMIN', 'message' => '最終のシステム管理者は停止できません'],
                ], 422);
            }
        }

        $this->changeWorkflowStatus($user, 'suspended', 'アカウントを停止する', 'system_admin');

        return response()->json(['status' => 'ok', 'data' => $this->formatUser($user->fresh())]);
    }

    public function activate(Request $request, int $id)
    {
        $this->authorizeRoles(['system_admin']);

        $user = User::findOrFail($id);
        $request->validate(['state_version' => 'required|integer']);

        if ((int) $request->state_version !== $user->state_version) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'CONFLICT', 'message' => '競合が発生しました'],
            ], 409);
        }

        $this->changeWorkflowStatus($user, 'active', 'アカウントを再有効化する', 'system_admin');

        return response()->json(['status' => 'ok', 'data' => $this->formatUser($user->fresh())]);
    }

    public function destroy(Request $request, int $id)
    {
        $this->authorizeRoles(['system_admin']);

        $user = User::findOrFail($id);
        $request->validate(['state_version' => 'required|integer']);

        if ((int) $request->state_version !== $user->state_version) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'CONFLICT', 'message' => '競合が発生しました'],
            ], 409);
        }

        // 最終管理者は削除不可
        if ($user->role === 'system_admin') {
            $adminCount = User::where('role', 'system_admin')->where('status', 'active')->count();
            if ($adminCount <= 1) {
                return response()->json([
                    'status' => 'error',
                    'error' => ['code' => 'LAST_ADMIN', 'message' => '最終のシステム管理者は削除できません'],
                ], 422);
            }
        }

        $this->changeWorkflowStatus($user, 'deleted', 'アカウントを削除する', 'system_admin');

        return response()->json(['status' => 'ok']);
    }

    public function resendInvite(Request $request, int $id)
    {
        $this->authorizeRoles(['system_admin', 'head_admin']);

        $user = User::findOrFail($id);
        $token = Str::random(64);
        $user->update([
            'invitation_token' => hash('sha256', $token),
            'invited_at' => now(),
            'invitation_expires_at' => now()->addHours(72),
            'status' => 'invited',
            'state_version' => $user->state_version + 1,
        ]);

        $this->audit('INVITE', 'User', $user->id, $user->full_name . '（再送）', null, ['status' => 'invited']);

        return response()->json(['status' => 'ok']);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'user_code' => $user->user_code,
            'last_name_kanji' => $user->last_name_kanji,
            'first_name_kanji' => $user->first_name_kanji,
            'last_name_kana' => $user->last_name_kana,
            'first_name_kana' => $user->first_name_kana,
            'full_name' => $user->full_name,
            'full_name_kana' => $user->full_name_kana,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'branch_id' => $user->branch_id,
            'job_title' => $user->job_title,
            'department' => $user->department,
            'status' => $user->status,
            'mfa_enabled' => $user->mfa_enabled,
            'notify_email' => $user->notify_email,
            'notify_in_app' => $user->notify_in_app,
            'locale' => $user->locale,
            'timezone' => $user->timezone,
            'admin_note' => $user->admin_note,
            'avatar_url' => $user->avatar_url,
            'invited_at' => $user->invited_at?->toIso8601String(),
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'state_version' => $user->state_version,
        ];
    }

    private function changeWorkflowStatus(User $user, string $newStatus, string $action, string $requiredRole): void
    {
        $before = $this->formatUser($user);
        $user->update([
            'status' => $newStatus,
            'state_version' => $user->state_version + 1,
        ]);
        $this->audit('STATUS_CHANGE', 'User', $user->id, $user->full_name . ' → ' . $newStatus, $before, $this->formatUser($user->fresh()));
    }

    private function authorizeRoles(array $roles): void
    {
        $user = auth('api')->user();
        if (!$user || !in_array($user->role, $roles)) {
            abort(403, '権限がありません');
        }
    }

    private function audit(string $action, string $type, int $id, string $label, ?array $before, ?array $after): void
    {
        AuditLog::create([
            'user_id' => auth('api')->id(),
            'user_name' => auth('api')->user()->full_name ?? '',
            'action' => $action,
            'target_type' => $type,
            'target_id' => $id,
            'target_label' => $label,
            'before_data' => $before,
            'after_data' => $after,
            'ip_address' => request()->ip(),
            'user_agent' => substr(request()->userAgent() ?? '', 0, 500),
            'created_at' => now(),
        ]);
    }
}
