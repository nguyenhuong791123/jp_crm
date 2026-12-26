<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\Inquiry;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $query = Inquiry::query();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('inquiry_id', 'like', "%{$search}%")
                  ->orWhere('guardian_name', 'like', "%{$search}%")
                  ->orWhere('student_name', 'like', "%{$search}%")
                  ->orWhere('inquiry_content', 'like', "%{$search}%");
            });
        }
        if ($status = $request->get('status')) $query->where('status', $status);
        if ($campus = $request->get('campus')) $query->where('campus', $campus);
        if ($type = $request->get('inquiry_type')) $query->where('inquiry_type', $type);
        if ($priority = $request->get('priority')) $query->where('priority', $priority);
        if ($assignee = $request->get('assignee')) $query->where('assignee', $assignee);
        if ($from = $request->get('from')) $query->where('inquiry_datetime', '>=', $from);
        if ($to = $request->get('to')) $query->where('inquiry_datetime', '<=', $to . ' 23:59:59');

        $perPage = min((int) $request->get('per_page', 20), 100);
        $paginated = $query->orderByDesc('inquiry_datetime')->paginate($perPage);

        return ApiResponse::paginated($paginated->items(), $paginated->total(), $perPage, $paginated->currentPage());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'inquiry_datetime' => 'required|date',
            'campus' => 'required|string',
            'inquiry_type' => 'required|string',
            'channel' => 'required|string',
            'status' => 'required|string',
            'inquiry_content' => 'required|string|max:5000',
        ]);

        $key = $request->header('Idempotency-Key');
        if ($key) {
            $existing = Inquiry::where('idempotency_key', $key)->first();
            if ($existing) {
                return ApiResponse::success($existing, '既存の問い合わせ', 200);
            }
        }

        $validated['inquiry_id'] = $this->generateInquiryId();
        $validated['state_version'] = 1;
        $validated['idempotency_key'] = $key;

        // Strip line breaks from guardian_name to prevent header injection
        if (isset($validated['guardian_name'])) {
            $validated['guardian_name'] = preg_replace('/[\r\n]/', '', $validated['guardian_name']);
        }

        $inquiry = Inquiry::create(array_merge($validated, $request->only([
            'brand', 'priority', 'student_id', 'student_name', 'student_name_kana',
            'grade', 'guardian_name', 'guardian_name_kana', 'guardian_relation',
            'guardian_phone', 'guardian_email', 'ai_summary', 'response_note',
            'next_action_date', 'assignee', 'escalation_to', 'internal_memo',
        ])));

        AuditLog::record('create', 't_interview', $inquiry->id, null, $inquiry->toArray());

        return ApiResponse::success($inquiry, '問い合わせを登録しました', 201, 1, ['id' => $inquiry->id]);
    }

    public function show(string $id)
    {
        $inquiry = Inquiry::findOrFail($id);
        return ApiResponse::success($inquiry, '', 200, $inquiry->state_version);
    }

    public function update(Request $request, string $id)
    {
        $inquiry = Inquiry::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $inquiry->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }

        $before = $inquiry->toArray();
        $inquiry->fill($request->except(['inquiry_id', 'state_version', '_method']));
        $inquiry->state_version = $inquiry->state_version + 1;
        $inquiry->save();

        AuditLog::record('update', 't_interview', $inquiry->id, $before, $inquiry->toArray());
        return ApiResponse::success($inquiry, '問い合わせを更新しました', 200, $inquiry->state_version);
    }

    public function destroy(string $id)
    {
        $inquiry = Inquiry::findOrFail($id);
        $inquiry->delete();
        AuditLog::record('delete', 't_interview', $id, null, null);
        return ApiResponse::success(null, '問い合わせを削除しました');
    }

    public function changeStatus(Request $request, string $id)
    {
        $inquiry = Inquiry::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $inquiry->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }

        $before = $inquiry->toArray();
        $inquiry->status = $request->input('status');
        $inquiry->state_version = $inquiry->state_version + 1;
        $inquiry->save();

        AuditLog::record('status_change', 't_interview', $inquiry->id, $before, $inquiry->toArray());
        return ApiResponse::success($inquiry, 'ステータスを変更しました', 200, $inquiry->state_version);
    }

    private function generateInquiryId(): string
    {
        $date = now()->format('Y-m');
        $last = Inquiry::where('inquiry_id', 'like', "INT-{$date}-%")
            ->orderByDesc('inquiry_id')->first();
        $seq = $last ? (int) substr($last->inquiry_id, -5) + 1 : 1;
        return sprintf('INT-%s-%05d', $date, $seq);
    }
}