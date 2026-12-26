<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\Grade;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    public function index(Request $request)
    {
        $query = Grade::query();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('student_name', 'like', "%{$search}%")
                  ->orWhere('result_code', 'like', "%{$search}%")
                  ->orWhere('exam_name', 'like', "%{$search}%");
            });
        }
        if ($campus = $request->get('campus')) $query->where('campus', $campus);
        if ($type = $request->get('exam_type')) $query->where('exam_type', $type);
        if ($grading = $request->get('grading_status')) $query->where('grading_status', $grading);
        if ($pf = $request->get('pass_fail')) $query->where('pass_fail', $pf);
        if ($request->get('ungraded_only')) $query->where('grading_status', 'ungraded');
        if ($from = $request->get('from')) $query->where('exam_date', '>=', $from);
        if ($to = $request->get('to')) $query->where('exam_date', '<=', $to);

        $perPage = min((int) $request->get('per_page', 20), 100);
        $paginated = $query->orderByDesc('exam_date')->paginate($perPage);

        return ApiResponse::paginated($paginated->items(), $paginated->total(), $perPage, $paginated->currentPage());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'exam_type' => 'required|string',
            'exam_name' => 'required|string|max:100',
            'exam_level' => 'required|string',
            'exam_mode' => 'required|string',
            'campus' => 'required|string',
            'class_name' => 'required|string|max:100',
            'exam_month' => 'required|string',
            'start_datetime' => 'required|date',
            'student_id' => 'required',
            'exam_date' => 'required|date',
            'result_month' => 'required|string',
            'max_score' => 'required|integer|min:1',
            'pass_fail' => 'required|string',
            'grading_method' => 'required|string',
            'grading_status' => 'required|string',
            'schedule_kind' => 'required|string',
            'schedule_status' => 'required|string',
        ]);

        $validated['result_code'] = $this->generateResultCode();
        $validated['schedule_code'] = $this->generateScheduleCode();
        $validated['state_version'] = 1;

        $grade = Grade::create(array_merge($validated, $request->only([
            'exam_unit', 'end_datetime', 'venue', 'supervisor', 'target_count',
            'schedule_note', 'student_name', 'pass_score', 'score', 'answer_time',
            'grader', 'second_grader', 'confirmed_date', 'feedback', 'internal_memo',
        ])));

        AuditLog::record('create', 't_exam_result', $grade->id, null, $grade->toArray());
        return ApiResponse::success($grade, '試験記録を登録しました', 201, 1, ['id' => $grade->id]);
    }

    public function show(string $id)
    {
        $grade = Grade::findOrFail($id);
        return ApiResponse::success($grade, '', 200, $grade->state_version);
    }

    public function update(Request $request, string $id)
    {
        $grade = Grade::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $grade->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }
        $before = $grade->toArray();
        $grade->fill($request->except(['result_code', 'schedule_code', 'state_version', '_method']));
        $grade->state_version = $grade->state_version + 1;
        $grade->save();
        AuditLog::record('update', 't_exam_result', $grade->id, $before, $grade->toArray());
        return ApiResponse::success($grade, '試験記録を更新しました', 200, $grade->state_version);
    }

    public function destroy(string $id)
    {
        $grade = Grade::findOrFail($id);
        $grade->delete();
        AuditLog::record('delete', 't_exam_result', $id, null, null);
        return ApiResponse::success(null, '試験記録を削除しました');
    }

    public function confirm(Request $request, string $id)
    {
        $grade = Grade::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $grade->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }
        $before = $grade->toArray();
        $grade->grading_status = 'confirmed';
        $grade->confirmed_date = now()->toDateString();
        $grade->state_version = $grade->state_version + 1;
        $grade->save();
        AuditLog::record('confirm', 't_exam_result', $grade->id, $before, $grade->toArray());
        return ApiResponse::success($grade, '成績を確定しました', 200, $grade->state_version);
    }

    private function generateResultCode(): string
    {
        $year = now()->format('Y');
        $last = Grade::where('result_code', 'like', "RES-{$year}-%")->orderByDesc('result_code')->first();
        $seq = $last ? (int) substr($last->result_code, -5) + 1 : 1;
        return sprintf('RES-%s-%05d', $year, $seq);
    }

    private function generateScheduleCode(): string
    {
        $year = now()->format('Y');
        $last = Grade::where('schedule_code', 'like', "SCH-{$year}-%")->orderByDesc('schedule_code')->first();
        $seq = $last ? (int) substr($last->schedule_code, -5) + 1 : 1;
        return sprintf('SCH-%s-%05d', $year, $seq);
    }
}