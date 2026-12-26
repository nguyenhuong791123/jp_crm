<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\Instructor;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class InstructorController extends Controller
{
    public function index(Request $request)
    {
        $query = Instructor::query();
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name_kanji', 'like', "%{$search}%")
                  ->orWhere('instructor_code', 'like', "%{$search}%");
            });
        }
        if ($school = $request->get('school')) {
            $query->whereJsonContains('assigned_schools', $school);
        }
        if ($status = $request->get('status')) $query->where('status', $status);
        if ($type = $request->get('employment_type')) $query->where('employment_type', $type);
        if ($request->get('alert_only')) $query->where('active_classes', 0);

        $perPage = min((int) $request->get('per_page', 20), 100);
        $paginated = $query->orderBy('name_kanji')->paginate($perPage);
        return ApiResponse::paginated($paginated->items(), $paginated->total(), $perPage, $paginated->currentPage());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name_kanji' => 'required|string|max:50',
            'name_kana' => 'required|string|max:50',
            'gender' => 'required|string',
            'birth_date' => 'required|date',
            'nationality' => 'required|string|max:30',
            'native_language' => 'required|string',
            'employment_type' => 'required|string',
            'joined_date' => 'required|date',
            'hourly_rate' => 'required|integer|min:100|max:50000',
            'email' => 'required|email|unique:m_instructor,email',
            'mobile_phone' => 'required|string',
            'postal_code' => 'required|string',
            'address' => 'required|string|max:100',
            'emergency_contact_name' => 'required|string|max:50',
            'emergency_contact_phone' => 'required|string',
            'assigned_schools' => 'required|array|min:1',
            'primary_school' => 'required|string',
            'subjects' => 'required|array|min:1',
            'target_grades' => 'required|array|min:1',
            'status' => 'required|string',
            'available_days' => 'required|array|min:1',
            'available_time_start' => 'required|string',
            'available_time_end' => 'required|string',
            'responsible_manager' => 'required|string',
            'privacy_consent' => 'required|boolean|accepted',
            'tax_category' => 'required|string',
        ]);

        $validated['instructor_code'] = $this->generateCode();
        $validated['state_version'] = 1;
        $validated['active_classes'] = 0;
        $validated['monthly_lessons'] = 0;
        $validated['avg_rating'] = 0.0;

        $instructor = Instructor::create(array_merge($validated, $request->only([
            'education', 'qualifications', 'probation_end_date',
            'contract_start_date', 'contract_end_date', 'max_monthly_lessons',
            'commute_allowance', 'commute_allowance_limit', 'bank_account',
            'residence_status', 'residence_expiry', 'specialties',
            'other_languages', 'shift_status_current', 'shift_notes', 'recent_notes',
        ])));

        AuditLog::record('create', 'm_instructor', $instructor->id, null, $instructor->toArray());
        return ApiResponse::success($instructor, '講師を登録しました', 201, 1, ['id' => $instructor->id]);
    }

    public function show(string $id)
    {
        $instructor = Instructor::findOrFail($id);
        return ApiResponse::success($instructor, '', 200, $instructor->state_version);
    }

    public function update(Request $request, string $id)
    {
        $instructor = Instructor::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $instructor->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }
        $before = $instructor->toArray();
        $instructor->fill($request->except(['instructor_code', 'state_version', '_method']));
        $instructor->state_version = $instructor->state_version + 1;
        $instructor->save();
        AuditLog::record('update', 'm_instructor', $instructor->id, $before, $instructor->toArray());
        return ApiResponse::success($instructor, '講師情報を更新しました', 200, $instructor->state_version);
    }

    public function destroy(string $id)
    {
        $instructor = Instructor::findOrFail($id);
        $instructor->delete();
        AuditLog::record('delete', 'm_instructor', $id, null, null);
        return ApiResponse::success(null, '講師を削除しました');
    }

    private function generateCode(): string
    {
        $year = now()->format('Y');
        $last = Instructor::where('instructor_code', 'like', "INS-{$year}-%")->orderByDesc('instructor_code')->first();
        $seq = $last ? (int) substr($last->instructor_code, -5) + 1 : 1;
        return sprintf('INS-%s-%05d', $year, $seq);
    }
}