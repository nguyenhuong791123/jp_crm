<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\Attendance;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $query = Attendance::query();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('student_name', 'like', "%{$search}%")
                  ->orWhere('student_id', 'like', "%{$search}%")
                  ->orWhere('lesson_name', 'like', "%{$search}%");
            });
        }
        if ($school = $request->get('school')) $query->where('school', $school);
        if ($program = $request->get('program')) $query->where('program', $program);
        if ($status = $request->get('status')) $query->where('status', $status);
        if ($instructor = $request->get('instructor')) $query->where('instructor', $instructor);
        if ($from = $request->get('lesson_from')) $query->where('lesson_date', '>=', $from);
        if ($to = $request->get('lesson_to')) $query->where('lesson_date', '<=', $to);
        if ($request->get('alert_only')) $query->where('alert_flag', true);

        $perPage = min((int) $request->get('per_page', 20), 100);
        $paginated = $query->orderByDesc('lesson_date')->paginate($perPage);

        return ApiResponse::paginated($paginated->items(), $paginated->total(), $perPage, $paginated->currentPage());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|string',
            'lesson_date' => 'required|date',
            'program' => 'required|string',
            'lesson_name' => 'required|string',
            'school' => 'required|string',
            'instructor' => 'required|string',
            'status' => 'required|string',
            'recorded_by' => 'required|string',
        ]);

        $key = $request->header('Idempotency-Key');
        if ($key) {
            $existing = Attendance::where('idempotency_key', $key)->first();
            if ($existing) {
                return ApiResponse::success($existing, '既存の出欠記録', 200);
            }
        }

        $validated['idempotency_key'] = $key;
        $validated['state_version'] = 1;
        $validated['recorded_at'] = now();

        // Alert check: 連続欠席
        if ($validated['status'] === 'absent') {
            $recentAbsences = Attendance::where('student_id', $validated['student_id'])
                ->where('status', 'absent')
                ->where('lesson_date', '>=', now()->subDays(30)->toDateString())
                ->count();
            if ($recentAbsences >= 1) {
                $validated['alert_flag'] = true;
                $validated['alert_message'] = '連続欠席アラート';
            }
        }

        $attendance = Attendance::create($validated);
        AuditLog::record('create', 't_record', $attendance->id, null, $attendance->toArray());

        return ApiResponse::success($attendance, '出欠を記録しました', 201);
    }

    public function show(string $id)
    {
        $attendance = Attendance::findOrFail($id);
        return ApiResponse::success($attendance, '', 200, $attendance->state_version);
    }

    public function update(Request $request, string $id)
    {
        $attendance = Attendance::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $attendance->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }

        $before = $attendance->toArray();
        $attendance->fill($request->except(['state_version', '_method']));
        $attendance->state_version = $attendance->state_version + 1;
        $attendance->save();

        AuditLog::record('update', 't_record', $attendance->id, $before, $attendance->toArray());
        return ApiResponse::success($attendance, '出欠記録を更新しました', 200, $attendance->state_version);
    }

    public function destroy(string $id)
    {
        $attendance = Attendance::findOrFail($id);
        $attendance->delete();
        AuditLog::record('delete', 't_record', $id, null, null);
        return ApiResponse::success(null, '出欠記録を削除しました');
    }
}