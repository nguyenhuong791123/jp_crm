<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeAdmin();
        $users = User::select(['id', 'name', 'email', 'role', 'campus', 'is_active', 'created_at'])->get();
        return ApiResponse::success($users);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();
        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|string|in:system_admin,hq_admin,campus_admin,staff',
            'campus' => 'nullable|string',
        ]);
        $validated['password'] = Hash::make($validated['password']);
        $validated['is_active'] = true;
        $validated['state_version'] = 1;
        $user = User::create($validated);
        AuditLog::record('create', 'users', $user->id, null, ['name' => $user->name, 'role' => $user->role]);
        return ApiResponse::success($user, 'ユーザーを作成しました', 201);
    }

    public function show(string $id)
    {
        $this->authorizeAdmin();
        return ApiResponse::success(User::findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $this->authorizeAdmin();
        $user = User::findOrFail($id);
        $before = ['name' => $user->name, 'role' => $user->role, 'is_active' => $user->is_active];

        $validated = $request->validate([
            'name' => 'sometimes|string|max:50',
            'role' => 'sometimes|string|in:system_admin,hq_admin,campus_admin,staff',
            'campus' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($request->filled('password')) {
            $request->validate(['password' => 'string|min:8']);
            $validated['password'] = Hash::make($request->input('password'));
        }

        $user->update($validated);
        AuditLog::record('update', 'users', $user->id, $before, ['name' => $user->name, 'role' => $user->role]);
        return ApiResponse::success($user, 'ユーザーを更新しました');
    }

    public function destroy(string $id)
    {
        $this->authorizeAdmin();
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            return ApiResponse::error('自分自身は削除できません', 403);
        }
        $user->update(['is_active' => false]);
        AuditLog::record('deactivate', 'users', $id, null, null);
        return ApiResponse::success(null, 'ユーザーを無効化しました');
    }

    private function authorizeAdmin(): void
    {
        $role = auth()->user()?->role;
        if (!in_array($role, ['system_admin', 'hq_admin'])) {
            abort(403, 'この操作を実行する権限がありません');
        }
    }
}