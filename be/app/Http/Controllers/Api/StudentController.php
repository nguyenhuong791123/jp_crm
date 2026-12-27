<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\AuditLog;
use App\Models\Workflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $q = Student::with('primaryInstructor');

        if ($search = $request->get('search')) {
            $q->where(function ($q) use ($search) {
                $q->where('student_code', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name_kana', 'like', "%{$search}%")
                    ->orWhere('first_name_kana', 'like', "%{$search}%");
            });
        }

        if ($status = $request->get('status')) $q->where('status', $status);
        if ($course = $request->get('course')) $q->where('course', $course);
        if ($branch = $request->get('school_branch')) $q->where('school_branch', $branch);
        if ($instructor = $request->get('primary_instructor_id')) $q->where('primary_instructor_id', $instructor);
        if ($request->get('suspended_only') === 'true') $q->where('status', 'suspended');

        if ($enrolledFrom = $request->get('enrolled_from')) {
            $q->where('enrollment_start_date', '>=', $enrolledFrom);
        }
        if ($enrolledTo = $request->get('enrolled_to')) {
            $q->where('enrollment_start_date', '<=', $enrolledTo);
        }

        $allowedSort = ['student_code', 'last_name', 'enrollment_start_date', 'status', 'attendance_rate', 'monthly_fee', 'last_lesson_date'];
        $sortBy = in_array($request->get('sort_by'), $allowedSort) ? $request->get('sort_by') : 'created_at';
        $sortDir = $request->get('sort_dir', 'desc') === 'asc' ? 'asc' : 'desc';
        $q->orderBy($sortBy, $sortDir);

        $perPage = min((int) $request->get('per_page', 20), 100);
        $students = $q->paginate($perPage);

        return response()->json([
            'status' => 'ok',
            'data' => $students->items(),
            'meta' => [
                'total' => $students->total(),
                'per_page' => $students->perPage(),
                'current_page' => $students->currentPage(),
                'last_page' => $students->lastPage(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeRoles(['system_admin', 'head_admin', 'branch_admin']);

        $validated = $this->validateStudentData($request);

        $student = DB::transaction(function () use ($validated) {
            $studentCode = 'STU-' . str_pad(Student::max('id') + 1, 5, '0', STR_PAD_LEFT);
            $validated['student_code'] = $studentCode;
            $validated['status'] = 'trial_applied';
            $validated['state_version'] = 1;
            $validated['attendance_rate'] = 0;

            return Student::create($validated);
        });

        $this->audit('CREATE', 'Student', $student->id, $student->full_name);

        return response()->json([
            'status' => 'ok',
            'data' => $student,
            'evidence' => ['student_id' => $student->id],
            'state_version' => $student->state_version,
        ], 201);
    }

    public function show(int $id)
    {
        $student = Student::with([
            'primaryInstructor',
            'courseTransitions',
            'attendances',
            'testScores',
        ])->findOrFail($id);

        $auditLogs = AuditLog::where('target_type', 'Student')
            ->where('target_id', $id)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return response()->json([
            'status' => 'ok',
            'data' => array_merge($student->toArray(), ['audit_logs' => $auditLogs]),
            'state_version' => $student->state_version,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $this->authorizeRoles(['system_admin', 'head_admin', 'branch_admin', 'staff']);

        $request->validate([
            'state_version' => 'required|integer',
            'edit_reason' => 'required|string|max:500',
        ]);

        $validated = $this->validateStudentData($request, false);
        $editReason = $request->input('edit_reason');

        [$student, $before] = DB::transaction(function () use ($id, $request, $validated) {
            // 行ロックを取得してから state_version を検証する
            $student = Student::lockForUpdate()->findOrFail($id);

            if ((int) $request->state_version !== $student->state_version) {
                // トランザクション内で競合を検出して例外をスローし、ロールバックさせる
                throw new \Illuminate\Http\Exceptions\HttpResponseException(
                    response()->json([
                        'status' => 'error',
                        'error' => ['code' => 'CONFLICT', 'message' => '他のユーザーが先に更新しています'],
                    ], 409)
                );
            }

            $before = $student->toArray();
            $validated = array_merge($validated ?? [], ['state_version' => $student->state_version + 1]);
            $student->update($validated);

            return [$student, $before];
        });

        $this->audit('UPDATE', 'Student', $student->id, $student->full_name, $before, $student->toArray(), $editReason);

        return response()->json([
            'status' => 'ok',
            'data' => $student->fresh(),
            'state_version' => $student->fresh()->state_version,
        ]);
    }

    public function changeStatus(Request $request, int $id)
    {
        $user = auth('api')->user();

        $request->validate([
            'action' => 'required|string',
            'state_version' => 'required|integer',
        ]);

        $action = $request->input('action');
        $stateVersion = (int) $request->input('state_version');

        $result = DB::transaction(function () use ($id, $action, $stateVersion, $user) {
            // 行ロックを取得してから state_version を検証する
            $student = Student::lockForUpdate()->findOrFail($id);

            if ($stateVersion !== $student->state_version) {
                throw new \Illuminate\Http\Exceptions\HttpResponseException(
                    response()->json([
                        'status' => 'error',
                        'error' => ['code' => 'CONFLICT', 'message' => '競合が発生しました'],
                    ], 409)
                );
            }

            // ワークフロー遷移検証
            $workflow = Workflow::where('module', 'enrolled_students')->with('transitions')->first();
            $newStatus = null;

            if ($workflow) {
                $allowedTransition = $workflow->transitions()
                    ->where('from_state', $student->status)
                    ->where('action', $action)
                    ->first();

                if (!$allowedTransition) {
                    throw new \Illuminate\Http\Exceptions\HttpResponseException(
                        response()->json([
                            'status' => 'error',
                            'error' => ['code' => 'INVALID_TRANSITION', 'message' => 'この操作は現在の状態では実行できません'],
                        ], 422)
                    );
                }

                // ロール検証
                $actorRole = $allowedTransition->actor_role;
                if ($actorRole !== 'system' && $actorRole !== $user->role) {
                    $roleHierarchy = ['staff' => 1, 'branch_admin' => 2, 'head_admin' => 3, 'system_admin' => 4];
                    $userLevel = $roleHierarchy[$user->role] ?? 0;
                    $requiredLevel = $roleHierarchy[$actorRole] ?? 99;
                    if ($userLevel < $requiredLevel) {
                        throw new \Illuminate\Http\Exceptions\HttpResponseException(
                            response()->json([
                                'status' => 'error',
                                'error' => ['code' => 'FORBIDDEN', 'message' => 'この操作を実行する権限がありません'],
                            ], 403)
                        );
                    }
                }

                $newStatus = $allowedTransition->to_state;
            } else {
                // ワークフローが未設定の場合のフォールバック
                $statusMap = [
                    '体験レッスン実施・出欠記録' => 'trial_done',
                    '入会手続きを確定する' => 'enrolled',
                    '受講開始日を迎えて受講中へ移行（自動）' => 'active',
                    '休会申請を受け付ける' => 'suspended',
                    '休会を解除して受講再開する' => 'active',
                    '修了・卒業処理を行う' => 'graduated',
                    '退会処理を行う' => 'withdrawn',
                    '入会見送りとしてクローズする' => 'withdrawn',
                    '休会から退会へ切り替える' => 'withdrawn',
                ];
                $newStatus = $statusMap[$action] ?? null;
                if (!$newStatus) {
                    throw new \Illuminate\Http\Exceptions\HttpResponseException(
                        response()->json([
                            'status' => 'error',
                            'error' => ['code' => 'INVALID_ACTION', 'message' => '無効な操作です'],
                        ], 422)
                    );
                }
            }

            $before = $student->toArray();
            $student->update([
                'status' => $newStatus,
                'state_version' => $student->state_version + 1,
            ]);

            return ['student' => $student, 'before' => $before, 'newStatus' => $newStatus];
        });

        $this->audit(
            'STATUS_CHANGE',
            'Student',
            $result['student']->id,
            $result['student']->full_name . ' → ' . $result['newStatus'],
            $result['before'],
            $result['student']->toArray()
        );

        return response()->json([
            'status' => 'ok',
            'data' => $result['student']->fresh(),
            'state_version' => $result['student']->fresh()->state_version,
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $this->authorizeRoles(['system_admin']);

        $request->validate(['state_version' => 'required|integer']);
        $stateVersion = (int) $request->input('state_version');

        $student = DB::transaction(function () use ($id, $stateVersion) {
            $student = Student::lockForUpdate()->findOrFail($id);

            if ($stateVersion !== $student->state_version) {
                throw new \Illuminate\Http\Exceptions\HttpResponseException(
                    response()->json([
                        'status' => 'error',
                        'error' => ['code' => 'CONFLICT', 'message' => '競合が発生しました'],
                    ], 409)
                );
            }

            $this->audit('DELETE', 'Student', $student->id, $student->full_name);
            $student->delete();

            return $student;
        });

        return response()->json(['status' => 'ok']);
    }

    private function validateStudentData(Request $request, bool $required = true): array
    {
        $rules = [
            'last_name' => ($required ? 'required' : 'sometimes') . '|string|max:20',
            'first_name' => ($required ? 'required' : 'sometimes') . '|string|max:20',
            'last_name_kana' => ($required ? 'required' : 'sometimes') . '|string|max:30',
            'first_name_kana' => ($required ? 'required' : 'sometimes') . '|string|max:30',
            'last_name_roman' => 'nullable|string|max:40|regex:/^[a-zA-Z\s]+$/',
            'first_name_roman' => 'nullable|string|max:40|regex:/^[a-zA-Z\s]+$/',
            'date_of_birth' => ($required ? 'required' : 'sometimes') . '|date|before:today',
            'gender' => 'nullable|string',
            'school_grade' => ($required ? 'required' : 'sometimes') . '|string',
            'attending_school' => 'nullable|string|max:100',
            'course' => ($required ? 'required' : 'sometimes') . '|string',
            'class_id' => 'nullable|string',
            'school_branch' => ($required ? 'required' : 'sometimes') . '|string',
            'primary_instructor_id' => 'nullable|integer',
            'sub_instructor_id' => 'nullable|integer|different:primary_instructor_id',
            'enrollment_start_date' => 'nullable|date',
            'contract_number' => 'nullable|string|max:30',
            'current_level' => 'nullable|string',
            'monthly_fee' => ($required ? 'required' : 'sometimes') . '|integer|min:0|max:999999999',
            'billing_cycle' => 'nullable|string',
            'discount_note' => 'nullable|string|max:100',
            'short_term_goal' => 'nullable|string|max:500',
            'long_term_goal' => 'nullable|string|max:500',
            'study_purpose' => 'nullable|array',
            'learning_notes' => 'nullable|string|max:1000',
            'guardian_name' => ($required ? 'required' : 'sometimes') . '|string|max:40',
            'guardian_relation' => 'nullable|string',
            'phone_primary' => ($required ? 'required' : 'sometimes') . '|string|max:20',
            'phone_secondary' => 'nullable|string|max:20',
            'guardian_email' => ($required ? 'required' : 'sometimes') . '|email:rfc|max:254',
            'line_contact' => 'nullable|string',
            'postal_code' => 'nullable|string|max:10',
            'prefecture' => 'nullable|string',
            'address_line1' => 'nullable|string|max:100',
            'address_line2' => 'nullable|string|max:100',
            'privacy_consent_status' => 'nullable|string',
            'privacy_consent_date' => 'nullable|date',
            'deletion_request' => 'boolean',
            'remarks' => 'nullable|string|max:2000',
            'legacy_id_v2' => 'nullable|string|max:50',
        ];

        return $request->validate($rules);
    }

    private function authorizeRoles(array $roles): void
    {
        $user = auth('api')->user();
        if (!$user || !in_array($user->role, $roles)) {
            abort(403, '権限がありません');
        }
    }

    private function audit(string $action, string $type, int $id, string $label, ?array $before = null, ?array $after = null, ?string $reason = null): void
    {
        $afterData = $after;
        if ($reason && $afterData !== null) {
            $afterData['_edit_reason'] = $reason;
        }
        AuditLog::create([
            'user_id' => auth('api')->id(),
            'user_name' => auth('api')->user()->full_name ?? '',
            'action' => $action,
            'target_type' => $type,
            'target_id' => $id,
            'target_label' => $label,
            'before_data' => $before,
            'after_data' => $afterData,
            'ip_address' => request()->ip(),
            'user_agent' => substr(request()->userAgent() ?? '', 0, 500),
            'created_at' => now(),
        ]);
    }
}
