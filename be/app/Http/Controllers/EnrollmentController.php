<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\Enrollment;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Enrollment::query();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('contract_no', 'like', "%{$search}%")
                  ->orWhere('student_last_name', 'like', "%{$search}%")
                  ->orWhere('student_first_name', 'like', "%{$search}%")
                  ->orWhere('guardian_last_name', 'like', "%{$search}%");
            });
        }
        if ($status = $request->get('status')) $query->where('status', $status);
        if ($brand = $request->get('brand')) $query->where('brand', $brand);
        if ($campus = $request->get('campus')) $query->where('campus', $campus);
        if ($from = $request->get('contract_from')) $query->where('contract_date', '>=', $from);
        if ($to = $request->get('contract_to')) $query->where('contract_date', '<=', $to);
        if ($request->get('approval_pending')) {
            $query->whereIn('status', ['applying']);
        }

        $perPage = min((int) $request->get('per_page', 20), 100);
        $paginated = $query->orderByDesc('created_at')->paginate($perPage);

        return ApiResponse::paginated($paginated->items(), $paginated->total(), $perPage, $paginated->currentPage());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'brand' => 'required|string',
            'campus' => 'required|string',
            'course' => 'required|string',
            'student_last_name' => 'required|string|max:20',
            'student_first_name' => 'required|string|max:20',
            'student_last_name_kana' => 'required|string|max:30',
            'student_first_name_kana' => 'required|string|max:30',
            'student_birthdate' => 'required|date',
            'grade' => 'required|string',
            'guardian_last_name' => 'required|string|max:20',
            'guardian_first_name' => 'required|string|max:20',
            'guardian_relation' => 'required|string',
            'guardian_email' => 'required|email',
            'guardian_mobile' => 'required|string',
            'postal_code' => 'required|string',
            'prefecture' => 'required|string',
            'address' => 'required|string|max:200',
            'contract_date' => 'required|date',
            'monthly_fee' => 'required|integer|min:1000|max:200000',
            'enrollment_fee_base' => 'required|integer|min:0|max:100000',
            'enrollment_fee_final' => 'required|integer|min:0',
            'staff' => 'required|string',
            'privacy_consent_flag' => 'required|boolean|accepted',
        ]);

        // Idempotency check
        $key = $request->header('Idempotency-Key');
        if ($key) {
            $existing = Enrollment::where('idempotency_key', $key)->first();
            if ($existing) {
                return ApiResponse::success($existing, '既存の受講契約', 200, $existing->state_version);
            }
        }

        $validated['contract_no'] = $this->generateContractNo();
        $validated['status'] = 'trial';
        $validated['state_version'] = 1;
        $validated['idempotency_key'] = $key;

        $enrollment = Enrollment::create($validated);
        AuditLog::record('create', 't_enroll', $enrollment->id, null, $enrollment->toArray());

        return ApiResponse::success($enrollment, '受講契約を登録しました', 201, 1, ['id' => $enrollment->id]);
    }

    public function show(string $id)
    {
        $enrollment = Enrollment::findOrFail($id);
        return ApiResponse::success($enrollment, '', 200, $enrollment->state_version);
    }

    public function update(Request $request, string $id)
    {
        $enrollment = Enrollment::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $enrollment->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }

        $before = $enrollment->toArray();
        $enrollment->fill($request->except(['contract_no', 'state_version', '_method']));
        $enrollment->state_version = $enrollment->state_version + 1;
        $enrollment->save();

        AuditLog::record('update', 't_enroll', $enrollment->id, $before, $enrollment->toArray());
        return ApiResponse::success($enrollment, '受講契約を更新しました', 200, $enrollment->state_version);
    }

    public function destroy(string $id)
    {
        $enrollment = Enrollment::findOrFail($id);
        $before = $enrollment->toArray();
        $enrollment->delete();
        AuditLog::record('delete', 't_enroll', $id, $before, null);
        return ApiResponse::success(null, '受講契約を削除しました');
    }

    public function changeStatus(Request $request, string $id)
    {
        $enrollment = Enrollment::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $enrollment->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }

        $allowedTransitions = $this->getAllowedTransitions($enrollment->status, auth()->user()->role);
        $newStatus = $request->input('status');
        if (!in_array($newStatus, $allowedTransitions)) {
            return ApiResponse::error('この状態遷移は許可されていません', 409);
        }

        $before = $enrollment->toArray();
        $enrollment->status = $newStatus;
        if ($newStatus === 'active' && !$enrollment->campus_approved_at) {
            $enrollment->campus_approved_at = now();
            $enrollment->campus_approver = auth()->user()->name;
        }
        if ($newStatus === 'active' && $enrollment->special_condition && $enrollment->special_condition !== 'なし') {
            $enrollment->hq_approved_at = now();
            $enrollment->hq_approver = auth()->user()->name;
        }
        $enrollment->state_version = $enrollment->state_version + 1;
        $enrollment->save();

        AuditLog::record('status_change', 't_enroll', $enrollment->id, $before, $enrollment->toArray());
        return ApiResponse::success($enrollment, 'ステータスを変更しました', 200, $enrollment->state_version);
    }

    private function getAllowedTransitions(string $currentStatus, string $role): array
    {
        $transitions = [
            'trial' => ['trial_done'],
            'trial_done' => ['applying', 'withdrawn'],
            'applying' => ['active'],
            'active' => ['suspended', 'graduated', 'withdrawn'],
            'suspended' => ['active', 'withdrawn'],
        ];

        $allowed = $transitions[$currentStatus] ?? [];

        // Role-based filtering
        if ($role === 'staff') {
            $allowed = array_filter($allowed, fn($s) => in_array($s, ['trial_done', 'withdrawn']));
        }

        return array_values($allowed);
    }

    private function generateContractNo(): string
    {
        $year = now()->format('Y');
        $last = Enrollment::where('contract_no', 'like', "ENR-{$year}-%")
            ->orderByDesc('contract_no')->first();
        $seq = $last ? (int) substr($last->contract_no, -5) + 1 : 1;
        return sprintf('ENR-%s-%05d', $year, $seq);
    }
}