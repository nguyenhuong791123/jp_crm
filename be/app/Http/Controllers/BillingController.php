<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\Billing;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $query = Billing::query();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                  ->orWhere('guardian_name', 'like', "%{$search}%")
                  ->orWhere('student_code', 'like', "%{$search}%");
            });
        }
        if ($school = $request->get('school')) $query->where('school', $school);
        if ($status = $request->get('status')) $query->where('status', $status);
        if ($month = $request->get('billing_month')) $query->where('billing_month', $month);
        if ($method = $request->get('payment_method')) $query->where('payment_method', $method);
        if ($request->get('unpaid_only')) $query->whereIn('status', ['overdue', 'issued', 'partial']);
        if ($from = $request->get('due_from')) $query->where('due_date', '>=', $from);
        if ($to = $request->get('due_to')) $query->where('due_date', '<=', $to);

        $perPage = min((int) $request->get('per_page', 20), 100);
        $paginated = $query->orderByDesc('created_at')->paginate($perPage);

        return ApiResponse::paginated($paginated->items(), $paginated->total(), $perPage, $paginated->currentPage());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'billing_month' => 'required|string',
            'issued_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:issued_date',
            'school' => 'required|string',
            'student_id' => 'required',
            'tuition_fee' => 'required|integer|min:0',
            'total_amount' => 'required|integer|min:0',
            'payment_method' => 'required|string',
        ]);

        $key = $request->header('Idempotency-Key');
        if ($key) {
            $existing = Billing::where('idempotency_key', $key)->first();
            if ($existing) {
                return ApiResponse::success($existing, '既存の請求', 200);
            }
        }

        $validated['invoice_no'] = $this->generateInvoiceNo();
        $validated['status'] = 'draft';
        $validated['paid_amount'] = 0;
        $validated['unpaid_amount'] = $validated['total_amount'];
        $validated['state_version'] = 1;
        $validated['idempotency_key'] = $key;

        $billing = Billing::create(array_merge($validated, $request->only([
            'guardian_name', 'guardian_tel', 'guardian_email', 'guardian_address',
            'student_code', 'course_name', 'enrollment_fee', 'material_fee',
            'seasonal_fee', 'other_fee', 'discount_amount', 'discount_reason',
            'line_items', 'bank_name', 'bank_branch', 'bank_account_type',
            'bank_account_no', 'bank_account_name', 'remitter_name',
            'auto_reminder_enabled', 'reminder_email',
            'message_to_guardian', 'internal_note',
        ])));

        AuditLog::record('create', 't_invoice', $billing->id, null, $billing->toArray());
        return ApiResponse::success($billing, '請求書を作成しました', 201, 1, ['id' => $billing->id]);
    }

    public function show(string $id)
    {
        $billing = Billing::findOrFail($id);
        return ApiResponse::success($billing, '', 200, $billing->state_version);
    }

    public function update(Request $request, string $id)
    {
        $billing = Billing::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $billing->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }

        $before = $billing->toArray();
        $billing->fill($request->except(['invoice_no', 'state_version', '_method']));
        $billing->state_version = $billing->state_version + 1;
        $billing->save();

        AuditLog::record('update', 't_invoice', $billing->id, $before, $billing->toArray());
        return ApiResponse::success($billing, '請求書を更新しました', 200, $billing->state_version);
    }

    public function destroy(string $id)
    {
        $billing = Billing::findOrFail($id);
        $billing->delete();
        AuditLog::record('delete', 't_invoice', $id, null, null);
        return ApiResponse::success(null, '請求書を削除しました');
    }

    public function changeStatus(Request $request, string $id)
    {
        $billing = Billing::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $billing->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }

        $before = $billing->toArray();
        $newStatus = $request->input('status');

        // Approve: set approver info
        if ($newStatus === 'issued') {
            $billing->approver_id = auth()->id();
            $billing->approved_at = now();
        }

        $billing->status = $newStatus;
        $billing->state_version = $billing->state_version + 1;
        $billing->save();

        AuditLog::record('status_change', 't_invoice', $billing->id, $before, $billing->toArray());
        return ApiResponse::success($billing, 'ステータスを変更しました', 200, $billing->state_version);
    }

    public function recordPayment(Request $request, string $id)
    {
        $billing = Billing::findOrFail($id);
        $amount = (int) $request->validate(['amount' => 'required|integer|min:1'])['amount'];

        $before = $billing->toArray();
        $billing->paid_amount = $billing->paid_amount + $amount;
        $billing->unpaid_amount = max(0, $billing->total_amount - $billing->paid_amount);
        $billing->status = $billing->unpaid_amount <= 0 ? 'paid' : 'partial';
        $billing->state_version = $billing->state_version + 1;
        $billing->save();

        AuditLog::record('payment', 't_invoice', $billing->id, $before, $billing->toArray());
        return ApiResponse::success($billing, '入金を記録しました', 200, $billing->state_version);
    }

    private function generateInvoiceNo(): string
    {
        $year = now()->format('Y');
        $last = Billing::where('invoice_no', 'like', "INV-{$year}-%")
            ->orderByDesc('invoice_no')->first();
        $seq = $last ? (int) substr($last->invoice_no, -5) + 1 : 1;
        return sprintf('INV-%s-%05d', $year, $seq);
    }
}