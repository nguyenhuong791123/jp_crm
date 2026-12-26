<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\BusinessFlow;
use Illuminate\Http\Request;

class BusinessFlowController extends Controller
{
    public function index()
    {
        return ApiResponse::success(BusinessFlow::all());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|unique:business_flows,code',
            'name' => 'required|string',
            'lanes' => 'required|array',
            'steps' => 'required|array',
        ]);
        $flow = BusinessFlow::create(array_merge($validated, [
            'is_active' => true,
            'state_version' => 1,
            'description' => $request->input('description'),
        ]));
        return ApiResponse::success($flow, '業務フローを作成しました', 201);
    }

    public function show(string $id)
    {
        return ApiResponse::success(BusinessFlow::findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $flow = BusinessFlow::findOrFail($id);
        $flow->update($request->only(['name', 'description', 'lanes', 'steps', 'is_active']));
        $flow->state_version = $flow->state_version + 1;
        $flow->save();
        return ApiResponse::success($flow, '業務フローを更新しました');
    }

    public function destroy(string $id)
    {
        BusinessFlow::findOrFail($id)->delete();
        return ApiResponse::success(null, '業務フローを削除しました');
    }
}