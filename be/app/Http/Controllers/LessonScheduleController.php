<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\LessonSchedule;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class LessonScheduleController extends Controller
{
    public function index(Request $request)
    {
        $query = LessonSchedule::query();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('class_name', 'like', "%{$search}%")
                  ->orWhere('instructor_id', 'like', "%{$search}%")
                  ->orWhere('room_id', 'like', "%{$search}%");
            });
        }
        if ($program = $request->get('program')) $query->where('program', $program);
        if ($format = $request->get('format')) $query->where('format', $format);
        if ($status = $request->get('status')) $query->where('status', $status);
        if ($instructor = $request->get('instructor')) $query->where('instructor_id', $instructor);
        if ($day = $request->get('day')) {
            $query->whereRaw("EXTRACT(DOW FROM lesson_date) = ?", [$this->dayToNum($day)]);
        }
        if ($from = $request->get('from')) $query->where('lesson_date', '>=', $from);FILE: be/app/Http/Controllers/LessonScheduleController.php
```php
<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\LessonSchedule;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class LessonScheduleController extends Controller
{
    public function index(Request $request)
    {
        $query = LessonSchedule::query();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('class_name', 'like', "%{$search}%")
                  ->orWhere('instructor_id', 'like', "%{$search}%")
                  ->orWhere('room_id', 'like', "%{$search}%");
            });
        }
        if ($program = $request->get('program')) $query->where('program', $program);
        if ($format = $request->get('format')) $query->where('format', $format);
        if ($status = $request->get('status')) $query->where('status', $status);
        if ($instructor = $request->get('instructor')) $query->where('instructor_id', $instructor);
        if ($from = $request->get('from')) $query->where('lesson_date', '>=', $from);
        if ($to = $request->get('to')) $query->where('lesson_date', '<=', $to);

        $perPage = min((int) $request->get('per_page', 20), 100);
        $paginated = $query->orderByDesc('lesson_date')->paginate($perPage);

        return ApiResponse::paginated($paginated->items(), $paginated->total(), $perPage, $paginated->currentPage());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'program' => 'required|string',
            'course_id' => 'required|string',
            'class_name' => 'required|string|max:100',
            'lesson_title' => 'required|string|max:100',
            'lesson_date' => 'required|date',
            'start_time' => 'required|string',
            'end_time' => 'required|string',
            'format' => 'required|string',
            'capacity' => 'required|integer|min:1',
            'instructor_id' => 'required|string',
            'status' => 'required|string',
        ]);

        $validated['lesson_code'] = $this->generateLessonCode();
        $validated['state_version'] = 1;
        $validated['enrolled_count'] = 0;
        $validated['attendance_rate'] = 0.0;

        $lesson = LessonSchedule::create(array_merge($validated, $request->only([
            'lesson_number', 'recurrence', 'recurrence_end_date', 'campus', 'room_id',
            'online_url', 'meeting_id', 'meeting_passcode', 'notify_online_url',
            'sub_instructor_id', 'staff_id', 'teaching_materials', 'homework',
            'next_lesson_theme', 'cancellation_reason', 'original_lesson_id',
            'transfer_students', 'notify_on_create', 'notify_reminder',
            'notification_message', 'internal_note',
        ])));

        AuditLog::record('create', 't_lesson_schedule', $lesson->id, null, $lesson->toArray());
        return ApiResponse::success($lesson, 'レッスンを登録しました', 201, 1, ['id' => $lesson->id]);
    }

    public function show(string $id)
    {
        $lesson = LessonSchedule::findOrFail($id);
        return ApiResponse::success($lesson, '', 200, $lesson->state_version);
    }

    public function update(Request $request, string $id)
    {
        $lesson = LessonSchedule::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $lesson->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }
        $before = $lesson->toArray();
        $lesson->fill($request->except(['lesson_code', 'state_version', '_method']));
        $lesson->state_version = $lesson->state_version + 1;
        $lesson->save();
        AuditLog::record('update', 't_lesson_schedule', $lesson->id, $before, $lesson->toArray());
        return ApiResponse::success($lesson, 'レッスンを更新しました', 200, $lesson->state_version);
    }

    public function destroy(string $id)
    {
        $lesson = LessonSchedule::findOrFail($id);
        $lesson->delete();
        AuditLog::record('delete', 't_lesson_schedule', $id, null, null);
        return ApiResponse::success(null, 'レッスンを削除しました');
    }

    public function changeStatus(Request $request, string $id)
    {
        $lesson = LessonSchedule::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $lesson->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }
        $before = $lesson->toArray();
        $lesson->status = $request->input('status');
        $lesson->state_version = $lesson->state_version + 1;
        $lesson->save();
        AuditLog::record('status_change', 't_lesson_schedule', $lesson->id, $before, $lesson->toArray());
        return ApiResponse::success($lesson, 'ステータスを変更しました', 200, $lesson->state_version);
    }

    private function generateLessonCode(): string
    {
        $year = now()->format('Y');
        $last = LessonSchedule::where('lesson_code', 'like', "LSN-{$year}-%")
            ->orderByDesc('lesson_code')->first();
        $seq = $last ? (int) substr($last->lesson_code, -5) + 1 : 1;
        return sprintf('LSN-%s-%05d', $year, $seq);
    }
}
```
