<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\Classroom;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class ClassroomController extends Controller
{
    public function index(Request $request)
    {
        $query = Classroom::query();
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('school_name', 'like', "%{$search}%")
                  ->orWhere('school_code', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }
        if ($status = $request->get('status')) $query->where('status', $status);
        if ($pref = $request->get('prefecture')) $query->where('prefecture', $pref);
        if ($program = $request->get('program')) {
            $query->whereJsonContains('program_types', $program);
        }

        $perPage = min((int) $request->get('per_page', 20), 100);
        $paginated = $query->orderBy('school_name')->paginate($perPage);
        return ApiResponse::paginated($paginated->items(), $paginated->total(), $perPage, $paginated->currentPage());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'school_name' => 'required|string|max:50|unique:m_school,school_name',
            'school_name_kana' => 'required|string|max:100',
            'status' => 'required|string',
            'program_types' => 'required|array|min:1',
            'open_date' => 'required|date',
            'postal_code' => 'required|string',
            'prefecture' => 'required|string',
            'city' => 'required|string|max:50',
            'address_detail' => 'required|string|max:200',
            'phone' => 'required|string',
            'email' => 'required|email|unique:m_school,email',
            'room_count' => 'required|integer|min:1',
            'total_capacity' => 'required|integer|min:1',
            'open_days' => 'required|array|min:1',
            'manager_id' => 'required|string',
        ]);

        $validated['school_code'] = $this->generateCode();
        $validated['state_version'] = 1;
        $validated['current_enrollment'] = 0;
        $validated['utilization_rate'] = 0.0;

        $classroom = Classroom::create(array_merge($validated, $request->only([
            'close_date', 'nearest_station', 'map_url', 'fax',
            'total_area', 'floor_count', 'barrier_free', 'bicycle_parking', 'car_parking',
            'common_facilities', 'open_time_weekday', 'close_time_weekday',
            'open_time_saturday', 'close_time_saturday', 'regular_holidays',
            'sub_manager_id', 'hq_contact_id', 'legacy_id_suitecrm', 'legacy_id_v2', 'notes',
        ])));

        AuditLog::record('create', 'm_school', $classroom->id, null, $classroom->toArray());
        return ApiResponse::success($classroom, '校舎を登録しました', 201, 1, ['id' => $classroom->id]);
    }

    public function show(string $id)
    {
        $classroom = Classroom::findOrFail($id);
        return ApiResponse::success($classroom, '', 200, $classroom->state_version);
    }

    public function update(Request $request, string $id)
    {
        $classroom = Classroom::findOrFail($id);
        $clientVersion = (int) $request->input('state_version');
        if ($clientVersion !== $classroom->state_version) {
            return ApiResponse::error('他のユーザーが更新しました。最新データを取得してください。', 409);
        }
        $before = $classroom->toArray();
        $classroom->fill($request->except(['school_code', 'state_version', '_method']));
        $classroom->state_version = $classroom->state_version + 1;
        $classroom->save();
        AuditLog::record('update', 'm_school', $classroom->id, $before, $classroom->toArray());
        return ApiResponse::success($classroom, '校舎情報を更新しました', 200, $classroom->state_version);
    }

    public function destroy(string $id)
    {
        $classroom = Classroom::findOrFail($id);
        $classroom->delete();
        AuditLog::record('delete', 'm_school', $id, null, null);
        return ApiResponse::success(null, '校舎を削除しました');
    }

    private function generateCode(): string
    {
        $last = Classroom::orderByDesc('school_code')->first();
        $seq = $last ? (int) substr($last->school_code, 4) + 1 : 1;
        return sprintf('SCH-%03d', $seq);
    }
}