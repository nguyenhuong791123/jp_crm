<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\AuditLog;
use App\Exceptions\ConflictException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $query = Student::query()->with('staff');

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('last_name', 'ilike', "%{$search}%")
                    ->orWhere('first_name', 'ilike', "%{$search}%")
                    ->orWhere('last_name_kana', 'ilike', "%{$search}%")
                    ->orWhere('first_name_kana', 'ilike', "%{$search}%")
                    ->orWhere('student_id', 'ilike', "%{$search}%")
                    ->orWhere('guardian1_name', 'ilike', "%{$search}%")
                    ->orWhere('guardian1_phone', 'ilike', "%{$search}%");
            });
        }

        if ($request->status && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->brand && $request->brand !== 'all') {
            $query->where('brand', $request->brand);
        }
        if ($request->campus && $request->campus !== 'all') {
            $query->where('campus', $request->campus);
        }
        if ($request->grade && $request->grade !== 'all') {
            $query->where('grade', $request->grade);
        }
        if ($request->enrolled_from) {
            $query->where('enrolled_date', '>=', $request->enrolled_from);
        }
        if ($request->enrolled_to) {
            $query->where('enrolled_date', '<=', $request->enrolled_to);
        }

        // ソート
        $sortBy = in_array($request->sort_by, ['student_id', 'last_name', 'enrolled_date', 'last_contact', 'created_at'])
            ? $request->sort_by : 'created_at';
        $sortDir = $request->sort_dir === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortDir);

        $students = $query->paginate($request->per_page ?? 20);

        return response()->json([
            'status' => 'success',
            'data' => $students->items(),
            'meta' => [
                'total' => $students->total(),
                'per_page' => $students->perPage(),
                'current_page' => $students->currentPage(),
                'last_page' => $students->lastPage(),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'last_name' => 'required|string|max:20',
            'first_name' => 'required|string|max:20',
            'last_name_kana' => 'required|string|max:20|regex:/^[ァ-ヶー\s]+$/u',
            'first_name_kana' => 'required|string|max:20|regex:/^[ァ-ヶー\s]+$/u',
            'gender' => 'required|in:男性,女性,回答しない',
            'birth_date' => 'required|date|before:today',
            'grade' => 'required|string',
            'status' => 'required|string',
            'brand' => 'required|string',
            'campus' => 'required|string',
            'guardian1_name' => 'required|string|max:40',
            'guardian1_name_kana' => 'required|string|max:40|regex:/^[ァ-ヶー\s]+$/u',
            'guardian1_relation' => 'required|string',
            'guardian1_phone' => 'required|string|regex:/^\d{2,4}-\d{2,4}-\d{4}$/',
            'guardian1_email' => 'required|email|max:254',
            'consent_date' => 'required|date|before_or_equal:today',
            'staff_id' => 'required|exists:users,id',
            'postal_code' => 'required|string|regex:/^\d{3}-\d{4}$/',
            'prefecture' => 'required|string',
            'city' => 'required|string|max:100',
        ]);

        // 重複チェック (idempotency_key)
        if ($request->idempotency_key) {
            $existing = Student::where('student_id', 'like', 'STU-%')->latest()->first();
            // idempotency_key による重複防止は別途実装
        }

        // 生徒IDの自動採番
        $lastStudent = Student::orderByDesc('id')->first();
        $nextNum = $lastStudent ? (intval(substr($lastStudent->student_id, 4)) + 1) : 1;
        $validated['student_id'] = 'STU-' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);
        $validated['state_version'] = 1;

        $student = Student::create($validated);

        AuditLog::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'user_role' => auth()->user()->role,
            'action' => 'CREATE',
            'target_table' => 'm_clients',
            'target_id' => $student->id,
            'after_data' => $student->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'description' => "生徒 {$student->last_name}{$student->first_name}（{$student->student_id}）を登録",
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $student,
            'state_version' => $student->state_version,
            'evidence' => ['id' => $student->id, 'student_id' => $student->student_id],
        ], 201);
    }

    public function show(string $studentId)
    {
        $student = Student::where('student_id', $studentId)->with(['staff', 'enrollments', 'inquiries'])->firstOrFail();

        return response()->json([
            'status' => 'success',
            'data' => $student,
            'state_version' => $student->state_version,
        ]);
    }

    public function update(Request $request, string $studentId)
    {
        $student = Student::where('student_id', $studentId)->firstOrFail();

        // 楽観的ロック
        if ($request->state_version !== null && $request->state_version != $student->state_version) {
            throw new ConflictException();
        }

        $validated = $request->validate([
            'last_name' => 'sometimes|required|string|max:20',
            'first_name' => 'sometimes|required|string|max:20',
            'last_name_kana' => 'sometimes|required|string|max:20|regex:/^[ァ-ヶー\s]+$/u',
            'first_name_kana' => 'sometimes|required|string|max:20|regex:/^[ァ-ヶー\s]+$/u',
            'gender' => 'sometimes|required|in:男性,女性,回答しない',
            'birth_date' => 'sometimes|required|date|before:today',
            'grade' => 'sometimes|required|string',
            'status' => 'sometimes|required|string',
            'brand' => 'sometimes|required|string',
            'campus' => 'sometimes|required|string',
        ]);

        $before = $student->toArray();
        $validated['state_version'] = $student->state_version + 1;
        $student->update($validated);

        AuditLog::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'user_role' => auth()->user()->role,
            'action' => 'UPDATE',
            'target_table' => 'm_clients',
            'target_id' => $student->id,
            'before_data' => $before,
            'after_data' => $student->fresh()->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'description' => "生徒 {$student->last_name}{$student->first_name}（{$student->student_id}）を更新",
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $student->fresh(),
            'state_version' => $student->fresh()->state_version,
            'evidence' => ['id' => $student->id, 'student_id' => $student->student_id],
        ]);
    }

    public function destroy(Request $request, string $studentId)
    {
        // 認可チェック
        if (!in_array(auth()->user()->role, ['system_admin', 'hq_manager'])) {
            return response()->json([
                'status' => 'error',
                'error' => ['code' => 'FORBIDDEN', 'message' => 'この操作を行う権限がありません']
            ], 403);
        }

        $student = Student::where('student_id', $studentId)->firstOrFail();

        // 楽観的ロック
        if ($request->state_version !== null && $request->state_version != $student->state_version) {
            throw new ConflictException();
        }

        $student->delete();

        AuditLog::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'user_role' => auth()->user()->role,
            'action' => 'DELETE',
            'target_table' => 'm_clients',
            'target_id' => $student->id,
            'before_data' => $student->toArray(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'description' => "生徒 {$student->last_name}{$student->first_name}（{$student->student_id}）を削除",
        ]);

        return response()->json(['status' => 'success', 'data' => ['message' => '削除しました']]);
    }
}