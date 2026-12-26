<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        if (!in_array($user->role, ['system_admin', 'hq_admin'])) {
            return ApiResponse::error('権限がありません', 403);
        }

        $query = AuditLog::query();
        if ($action = $request->get('action')) $query->where('action', $action);
        if ($table = $request->get('target_table')) $query->where('target_table', $table);
        if ($userId = $request->get('user_id')) $query->where('user_id', $userId);
        if ($from = $request->get('from')) $query->where('created_at', '>=', $from);
        if ($to = $request->get('to')) $query->where('created_at', '<=', $to . ' 23:59:59');

        $perPage = min((int) $request->get('per_page', 20), 100);
        $paginated = $query->orderByDesc('created_at')->paginate($perPage);

        return ApiResponse::paginated($paginated->items(), $paginated->total(), $perPage, $paginated->currentPage());
    }

    public function show(string $id)
    {
        $user = auth()->user();
        if (!in_array($user->role, ['system_admin', 'hq_admin'])) {
            return ApiResponse::error('権限がありません', 403);
        }
        return ApiResponse::success(AuditLog::findOrFail($id));
    }
}