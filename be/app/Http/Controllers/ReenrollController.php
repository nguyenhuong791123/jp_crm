<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\Reenroll;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class ReenrollController extends Controller
{
    public function index(Request $request)
    {
        $query = Reenroll::query();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('app_no', 'like', "%{$search}%")
                  ->orWhere('student_name', 'like', "%{$search}%")
                  ->orWhere('guardian_name', 'like', "%{$search}%");
            });
        }
        if ($status = $request->get('status')) $query->where('status', $status);
        if ($campus = $request->get('campus')) $query->where('campus', $campus);
        if ($brand = $request->get('brand')) $query->where('brand', $brand);
        if ($fee_type = $request->get('fee_type')) $query->where('fee_type', $fee_type);
        if ($request->get('unpaid_only')) $query->where('unpaid_flag', 'あり');
        if ($from = $request->get('from')) $query->where('applied_at', '>=', $from);
        if ($to = $request->get('to')) $query->where('applied_at', '<=', $to);

        $perPage = min((int) $request->get('per_page', 20), 100);
        $paginated = $query->orderByDesc('applied_at')->paginate($perPage);

        return ApiResponse::paginated($paginated->items(), $paginated->total(), $perPage, $paginated->currentPage());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'applied_at' => 'required|date|before_or_equal:today',
            'student_id' => 'required',
            'brand' => 'required|string',
            'campus' => 'required|string',
            'desired_start' => 'required|date|after_or_equal:applied_at',
            'unpaid_flag' => 'required|string',
            'fee_type' => 'required|string',
        ]);

        $validated['app_no'] = $this->generateAppNo();
        $validated['status'] = 'applying';
        $validated['state_version'] = 1;

        $reenroll = Reenroll::create(array_merge($validated, $request->only([
            'staff_id', 'student_name', 'student_name_kana', 'student_dob',
            'guardian_name', 'guardian_relation', 'guardian_phone', 'guardian_email',
            'grade', 'prev_exit_date', 'prev_exit_reason', 'prev_enrollment_months',
            'prev_course', 'prev_instructor', 'unpaid_amount', 'unpaid_resolution',
            'level_assessment', 'assessment_date', 'assessment_instructor',
            'assessed_level', 'assessment_comment',
            'enrollment_fee', 'monthly_fee', 'billing_start_month',
            'fee_discount_reason', 'remarks', 'preferred_schedule',
        ])));

        AuditLog::record('create', 't_reenroll', $reenroll->id, null, $reenroll->toArray());
        return ApiResponse::success($reenroll, '再入塾申請を登録しました', 201, 1, ['id' => $reenroll->id]);
    }

    public function show(string $id)
    {
        $reenroll = Reenroll::findOrFail($id);
        return ApiResponse::success($reenroll, '', 200, $reenroll->state_version);
    }

    public function update(Request $request, string $id)
    {
        $reenroll = Reenroll::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $reenroll->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }
        $before = $reenroll->toArray();
        $reenroll->fill($request->except(['app_no', 'state_version', '_method']));
        $reenroll->state_version = $reenroll->state_version + 1;
        $reenroll->save();
        AuditLog::record('update', 't_reenroll', $reenroll->id, $before, $reenroll->toArray());
        return ApiResponse::success($reenroll, '再入塾申請を更新しました', 200, $reenroll->state_version);
    }

    public function destroy(string $id)
    {
        $reenroll = Reenroll::findOrFail($id);
        $reenroll->delete();
        AuditLog::record('delete', 't_reenroll', $id, null, null);
        return ApiResponse::success(null, '再入塾申請を削除しました');
    }

    public function changeStatus(Request $request, string $id)
    {
        $reenroll = Reenroll::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $reenroll->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }
        $before = $reenroll->toArray();
        $newStatus = $request->input('status');
        if ($newStatus === 'campus_approved') {
            $reenroll->campus_approver = auth()->user()->name;
            $reenroll->campus_approved_at = now();
        }
        if ($newStatus === 'hq_approved') {
            $reenroll->hq_approver = auth()->user()->name;
            $reenroll->hq_approved_at = now();
        }
        $reenroll->status = $newStatus;
        $reenroll->state_version = $reenroll->state_version + 1;
        $reenroll->save();
        AuditLog::record('status_change', 't_reenroll', $reenroll->id, $before, $reenroll->toArray());
        return ApiResponse::success($reenroll, 'ステータスを変更しました', 200, $reenroll->state_version);
    }

    private function generateAppNo(): string
    {
        $year = now()->format('Y');
        $last = Reenroll::where('app_no', 'like', "REE-{$year}-%")->orderByDesc('app_no')->first();
        $seq = $last ? (int) substr($last->app_no, -5) + 1 : 1;
        return sprintf('REE-%s-%05d', $year, $seq);
    }
}