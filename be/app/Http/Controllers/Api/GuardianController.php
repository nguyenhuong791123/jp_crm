<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Models\AuditLog;
use App\Models\Workflow;
use Illuminate\Http\Request;

class GuardianController extends Controller
{
    public function index(Request $request)
    {
        $q = Guardian::withCount('students');

        if ($search = $request->get('search')) {
            $q->where(function ($q) use ($search) {
                $q->where('last_name', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('phone_primary', 'like', "%{$search}%")
                    ->orWhere('email_primary', 'like', "%{$search}%");
            });
        }

        if ($consent = $request->get('consent_status')) $q->where('consent_status', $consent);
        if ($school = $request->get('school')) $q->where('school', $school);
        if ($request->get('deletion_only') === 'true') $q->whereNotNull('deletion_requested_at');

        if ($consentFrom = $request->get('consent_from')) {
            $q->where('consent_date', '>=', $consentFrom);
        }
        if ($consentTo = $request->get('consent_to')) {
            $q->where('consent_date', '<=', $consentTo);
        }

        $allowedSort = ['guardian_code', 'last_name', 'consent_date', 'created_at', 'updated_at'];
        $sortBy = in_array($request->get('sort_by'), $allowedSort) ? $request->get('sort_by') : 'created_at';
        $sortDir = $request->get('sort_dir', 'desc') === 'asc' ? 'asc' : 'desc';
        $q->orderBy($sortBy, $sortDir);

        $perPage = min((int) $request->get('per_page', 20), 100);
        $guardians = $q->paginate($perPage);

        return response()->json([
            'status' => 'ok',
            'data' => $guardians->items(),
            'meta' => [
                'total' => $guardians->total(),
                'per_page' => $guardians->perPage(),
                'current_page' => $guardians->currentPage(),
                'last_page' => $guardians->lastPage(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateGuardianData($request);

        $guardianCode = 'GRD-' . now()->format('Y') . '-' . str_pad(Guardian::max('id') + 1, 5, '0', STR_PAD_LEFT);
        $validated['guardian_code'] = $guardianCode;
        $validated['consent_status'] = 'registered';
        $validated['registered_by'] = auth('api')->id();
        $validated['state_version'] = 1;

        $guardian = Guardian::create($validated);

        $this->audit('CREATE', 'Guardian', $guardian->id, $guardian->full_name);

        return response()->json([
            'status' => 'ok',
            'data' => $guardian,
            'evidence' => ['guardian_id' => $guardian->id],
            'state_version' => $guardian->state_version,
        ], 201);
    }

    public function show(int $id)
    {
        $guardian = Guardian::with(['students', 'consentStaff'])->findOrFail($id);
        $auditLogs = AuditLog::where('target_type', 'Guardian')
            ->where('target_id', $id)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return response()->json([
            'status' => 'ok',
            'data' => array_merge($guardian->toArray(), ['audit_logs' => $auditLogs]),
            'state_version' => $guardian->state_version,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $guardian = Guardian::findOrFail($id);

        $request->validate(['state_version' => 'required|integer']);

        if ((int) $request->state_version !== $guardian->state_version) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'CONFLICT', 'message' => '他のユーザーが先に更新しています'],
            ], 409);
        }

        $validated = $this->validateGuardianData($request, false);
        $before = $guardian->toArray();
        $validated['state_version'] = $guardian->state_version + 1;
        $guardian->update($validated);

        $this->audit('UPDATE', 'Guardian', $guardian->id, $guardian->full_name, $before, $guardian->toArray());

        return response()->json([
            'status' => 'ok',
            'data' => $guardian->fresh(),
            'state_version' => $guardian->state_version,
        ]);
    }

    public function changeStatus(Request $request, int $id)
    {
        $this->authorizeRoles(['system_admin', 'head_admin', 'branch_admin', 'staff']);

        $guardian = Guardian::findOrFail($id);
        $user = auth('api')->user();

        $request->validate([
            'action' => 'required|string',
            'state_version' => 'required|integer',
        ]);

        if ((int) $request->state_version !== $guardian->state_version) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'CONFLICT', 'message' => '競合が発生しました'],
            ], 409);
        }

        // ワークフロー検証
        $workflow = Workflow::where('module', 'guardian_management')->with('transitions')->first();

        $newStatus = null;
        if ($workflow) {
            $transition = $workflow->transitions()
                ->where('from_state', $guardian->consent_status)
                ->where('action', $request->action)
                ->first();

            if (!$transition) {
                return response()->json([
                    'status' => 'error',
                    'error' => ['code' => 'INVALID_TRANSITION', 'message' => 'この操作は現在の状態では実行できません'],
                ], 422);
            }

            $actorRole = $transition->actor_role;
            if ($actorRole !== 'system' && $actorRole !== $user->role) {
                $roleHierarchy = ['staff' => 1, 'branch_admin' => 2, 'head_admin' => 3, 'system_admin' => 4];
                if (($roleHierarchy[$user->role] ?? 0) < ($roleHierarchy[$actorRole] ?? 99)) {
                    return response()->json([
                        'status' => 'error',
                        'error' => ['code' => 'FORBIDDEN', 'message' => '権限がありません'],
                    ], 403);
                }
            }

            $newStatus = $transition->to_state;
        } else {
            $map = [
                '個人情報取扱同意を記録する' => 'consented',
                '同意撤回を受け付ける' => 'consent_revoked',
                '個人情報削除依頼を受け付ける' => 'deletion_requested',
                '個人情報削除を実行・完了する' => 'deleted',
            ];
            $newStatus = $map[$request->action] ?? null;
        }

        if (!$newStatus) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'INVALID_ACTION', 'message' => '無効な操作です'],
            ], 422);
        }

        $before = $guardian->toArray();
        $updateData = [
            'consent_status' => $newStatus,
            'state_version' => $guardian->state_version + 1,
        ];

        if ($newStatus === 'consented') {
            $updateData['consent_date'] = $request->get('consent_date', now()->toDateString());
            $updateData['consent_method'] = $request->get('consent_method');
            $updateData['consent_staff_id'] = $user->id;
        }
        if ($newStatus === 'deletion_requested') {
            $updateData['deletion_requested_at'] = now()->toDateString();
            $updateData['deletion_staff_id'] = $user->id;
            $updateData['deletion_reason'] = $request->get('deletion_reason');
        }

        $guardianFILE: be/app/Http/Controllers/Api/GuardianController.php
```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Models\AuditLog;
use App\Models\Workflow;
use Illuminate\Http\Request;

class GuardianController extends Controller
{
    public function index(Request $request)
    {
        $q = Guardian::withCount('students');

        if ($search = $request->get('search')) {
            $q->where(function ($q) use ($search) {
                $q->where('last_name', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('phone_primary', 'like', "%{$search}%")
                    ->orWhere('email_primary', 'like', "%{$search}%");
            });
        }

        if ($consent = $request->get('consent_status')) $q->where('consent_status', $consent);
        if ($school = $request->get('school')) $q->where('school', $school);
        if ($request->get('deletion_only') === 'true') $q->whereNotNull('deletion_requested_at');

        if ($from = $request->get('consent_from')) $q->where('consent_date', '>=', $from);
        if ($to = $request->get('consent_to')) $q->where('consent_date', '<=', $to);

        $allowedSort = ['guardian_code', 'last_name', 'consent_date', 'created_at', 'updated_at'];
        $sortBy = in_array($request->get('sort_by'), $allowedSort) ? $request->get('sort_by') : 'created_at';
        $sortDir = $request->get('sort_dir', 'desc') === 'asc' ? 'asc' : 'desc';
        $q->orderBy($sortBy, $sortDir);

        $perPage = min((int) $request->get('per_page', 20), 100);
        $guardians = $q->paginate($perPage);

        return response()->json([
            'status' => 'ok',
            'data' => $guardians->items(),
            'meta' => [
                'total' => $guardians->total(),
                'per_page' => $guardians->perPage(),
                'current_page' => $guardians->currentPage(),
                'last_page' => $guardians->lastPage(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateGuardianData($request);
        $guardianCode = 'GRD-' . now()->format('Y') . '-' . str_pad(Guardian::max('id') + 1, 5, '0', STR_PAD_LEFT);
        $validated['guardian_code'] = $guardianCode;
        $validated['consent_status'] = 'registered';
        $validated['registered_by'] = auth('api')->id();
        $validated['state_version'] = 1;

        $guardian = Guardian::create($validated);
        $this->audit('CREATE', 'Guardian', $guardian->id, $guardian->full_name);

        return response()->json([
            'status' => 'ok',
            'data' => $guardian,
            'evidence' => ['guardian_id' => $guardian->id],
            'state_version' => $guardian->state_version,
        ], 201);
    }

    public function show(int $id)
    {
        $guardian = Guardian::with(['students', 'consentStaff'])->findOrFail($id);
        $auditLogs = AuditLog::where('target_type', 'Guardian')
            ->where('target_id', $id)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return response()->json([
            'status' => 'ok',
            'data' => array_merge($guardian->toArray(), ['audit_logs' => $auditLogs]),
            'state_version' => $guardian->state_version,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $guardian = Guardian::findOrFail($id);
        $request->validate(['state_version' => 'required|integer']);

        if ((int) $request->state_version !== $guardian->state_version) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'CONFLICT', 'message' => '他のユーザーが先に更新しています'],
            ], 409);
        }

        $validated = $this->validateGuardianData($request, false);
        $before = $guardian->toArray();
        $validated['state_version'] = $guardian->state_version + 1;
        $guardian->update($validated);
        $this->audit('UPDATE', 'Guardian', $guardian->id, $guardian->full_name, $before, $guardian->toArray());

        return response()->json([
            'status' => 'ok',
            'data' => $guardian->fresh(),
            'state_version' => $guardian->state_version,
        ]);
    }

    public function changeStatus(Request $request, int $id)
    {
        $guardian = Guardian::findOrFail($id);
        $user = auth('api')->user();

        $request->validate([
            'action' => 'required|string',
            'state_version' => 'required|integer',
        ]);

        if ((int) $request->state_version !== $guardian->state_version) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'CONFLICT', 'message' => '競合が発生しました'],
            ], 409);
        }

        $workflow = Workflow::where('module', 'guardian_management')->with('transitions')->first();
        $newStatus = null;

        if ($workflow) {
            $transition = $workflow->transitions()
                ->where('from_state', $guardian->consent_status)
                ->where('action', $request->action)
                ->first();

            if (!$transition) {
                return response()->json([
                    'status' => 'error',
                    'error' => ['code' => 'INVALID_TRANSITION', 'message' => 'この操作は現在の状態では実行できません'],
                ], 422);
            }

            $roleHierarchy = ['staff' => 1, 'branch_admin' => 2, 'head_admin' => 3, 'system_admin' => 4];
            $actorRole = $transition->actor_role;
            if ($actorRole !== 'system' && ($roleHierarchy[$user->role] ?? 0) < ($roleHierarchy[$actorRole] ?? 99)) {
                return response()->json([
                    'status' => 'error',
                    'error' => ['code' => 'FORBIDDEN', 'message' => '権限がありません'],
                ], 403);
            }
            $newStatus = $transition->to_state;
        } else {
            $map = [
                '個人情報取扱同意を記録する' => 'consented',
                '同意撤回を受け付ける' => 'consent_revoked',
                '個人情報削除依頼を受け付ける' => 'deletion_requested',
                '個人情報削除を実行・完了する' => 'deleted',
            ];
            $newStatus = $map[$request->action] ?? null;
        }

        if (!$newStatus) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'INVALID_ACTION', 'message' => '無効な操作です'],
            ], 422);
        }

        $before = $guardian->toArray();
        $updateData = [
            'consent_status' => $newStatus,
            'state_version' => $guardian->state_version + 1,
        ];

        if ($newStatus === 'consented') {
            $updateData['consent_date'] = $request->get('consent_date', now()->toDateString());
            $updateData['consent_method'] = $request->get('consent_method');
            $updateData['consent_staff_id'] = $user->id;
        }
        if ($newStatus === 'deletion_requested') {
            $updateData['deletion_requested_at'] = now()->toDateString();
            $updateData['deletion_staff_id'] = $user->id;
            $updateData['deletion_reason'] = $request->get('deletion_reason');
        }

        $guardian->update($updateData);
        $this->audit('STATUS_CHANGE', 'Guardian', $guardian->id, $guardian->full_name . ' → ' . $newStatus, $before, $guardian->toArray());

        return response()->json([
            'status' => 'ok',
            'data' => $guardian->fresh(),
            'state_version' => $guardian->state_version,
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $this->authorizeRoles(['system_admin']);
        $guardian = Guardian::findOrFail($id);
        $request->validate(['state_version' => 'required|integer']);

        if ((int) $request->state_version !== $guardian->state_version) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'CONFLICT', 'message' => '競合が発生しました'],
            ], 409);
        }

        $this->audit('DELETE', 'Guardian', $guardian->id, $guardian->full_name);
        $guardian->delete();

        return response()->json(['status' => 'ok']);
    }

    private function validateGuardianData(Request $request, bool $required = true): array
    {
        $r = $required ? 'required' : 'sometimes';
        return $request->validate([
            'last_name' => "{$r}|string|max:50",
            'first_name' => "{$r}|string|max:50",
            'last_name_kana' => "{$r}|string|max:50",
            'first_name_kana' => "{$r}|string|max:50",
            'relationship' => "{$r}|string",
            'language' => 'nullable|string',
            'school' => "{$r}|string",
            'phone_primary' => "{$r}|string|max:20",
            'phone_secondary' => 'nullable|string|max:20',
            'email_primary' => "{$r}|email:rfc|max:255",
            'email_secondary' => 'nullable|email:rfc|max:255',
            'postal_code' => 'nullable|string|max:10',
            'prefecture' => 'nullable|string',
            'address_line1' => 'nullable|string|max:200',
            'address_line2' => 'nullable|string|max:100',
            'contact_hours' => 'nullable|string|max:100',
            'contact_preference' => 'nullable|string',
            'line_linked' => 'boolean',
            'consent_method' => 'nullable|string',
            'consent_date' => 'nullable|date',
            'consent_document_location' => 'nullable|string|max:200',
            'deletion_reason' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:2000',
            'internal_memo' => 'nullable|string|max:2000',
            'legacy_id_suitecrm' => 'nullable|string|max:100',
            'legacy_id_v2' => 'nullable|string|max:100',
        ]);
    }

    private function authorizeRoles(array $roles): void
    {
        $user = auth('api')->user();
        if (!$user || !in_array($user->role, $roles)) {
            abort(403, '権限がありません');
        }
    }

    private function audit(string $action, string $type, int $id, string $label, ?array $before = null, ?array $after = null): void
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
```
