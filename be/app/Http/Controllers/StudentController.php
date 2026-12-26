<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\Student;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $query = Student::query();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('last_name', 'like', "%{$search}%")
                  ->orWhere('first_name', 'like', "%{$search}%")
                  ->orWhere('student_id', 'like', "%{$search}%")
                  ->orWhere('guardian1_name', 'like', "%{$search}%")
                  ->orWhere('guardian1_phone', 'like', "%{$search}%");
            });
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        if ($brand = $request->get('brand')) {
            $query->where('brand', $brand);
        }
        if ($campus = $request->get('campus')) {
            $query->where('campus', $campus);
        }
        if ($grade = $request->get('grade')) {
            $query->where('grade', $grade);
        }
        if ($staff = $request->get('staff')) {
            $query->where('staff', $staff);
        }
        if ($from = $request->get('enrolled_from')) {
            $query->where('enrolled_date', '>=', $from);
        }
        if ($to = $request->get('enrolled_to')) {
            $query->where('enrolled_date', '<=', $to);
        }

        $allowedSorts = ['student_id', 'last_name', 'grade', 'brand', 'campus', 'status', 'enrolled_date', 'last_contact'];
        $sortBy = in_array($request->get('sort_by'), $allowedSorts) ? $request->get('sort_by') : 'created_at';
        $sortDir = $request->get('sort_dir', 'desc') === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortDir);

        $perPage = min((int) $request->get('per_page', 20), 100);
        $paginated = $query->paginate($perPage);

        return ApiResponse::paginated($paginated->items(), $paginated->total(), $perPage, $paginated->currentPage());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'last_name' => 'required|string|max:20',
            'first_name' => 'required|string|max:20',
            'last_name_kana' => 'required|string|max:20',
            'first_name_kana' => 'required|string|max:20',
            'gender' => 'required|string',
            'birth_date' => 'required|date|before:today',
            'grade' => 'required|string',
            'status' => 'required|string',
            'brand' => 'required|string',
            'campus' => 'required|string',
            'guardian1_name' => 'required|string|max:40',
            'guardian1_name_kana' => 'required|string|max:40',
            'guardian1_relation' => 'required|string',
            'guardian1_phone' => 'required|string',
            'guardian1_email' => 'required|email',
            'consent_date' => 'required|date|before_or_equal:today',
            'staff' => 'required|string',
        ]);

        $validated['student_id'] = $this->generateStudentId();
        $validated['state_version'] = 1;

        $student = Student::create($validated);
        AuditLog::record('create', 'm_client', $student->id, null, $student->toArray());

        return ApiResponse::success($student, '生徒を登録しました', 201, 1, ['id' => $student->id]);
    }

    public function show(string $id)
    {
        $student = Student::findOrFail($id);
        return ApiResponse::success($student, '', 200, $student->state_version);
    }

    public function update(Request $request, string $id)
    {
        $student = Student::findOrFail($id);

        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $student->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }

        $before = $student->toArray();
        $student->fill($request->except(['student_id', 'state_version', '_method']));
        $student->state_version = $student->state_version + 1;
        $student->save();

        AuditLog::record('update', 'm_client', $student->id, $before, $student->toArray());

        return ApiResponse::success($student, '生徒情報を更新しました', 200, $student->state_version);
    }

    public function destroy(string $id)
    {
        $student = Student::findOrFail($id);
        $before = $student->toArray();
        $student->delete();
        AuditLog::record('delete', 'm_client', $id, $before, null);
        return ApiResponse::success(null, '生徒を削除しました');
    }

    public function changeStatus(Request $request, string $id)
    {
        $student = Student::findOrFail($id);

        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $student->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }

        $before = $student->toArray();
        $student->status = $request->input('status');
        $student->state_version = $student->state_version + 1;
        $student->save();

        AuditLog::record('status_change', 'm_client', $student->id, $before, $student->toArray());

        return ApiResponse::success($student, 'ステータスを変更しました', 200, $student->state_version);
    }

    private function generateStudentId(): string
    {
        $year = now()->format('Y');
        $last = Student::where('student_id', 'like', "STU-{$year}-%")
            ->orderByDesc('student_id')->first();
        $seq = $last ? (int) substr($last->student_id, -4) + 1 : 1;
        return sprintf('STU-%s-%04d', $year, $seq);
    }
}