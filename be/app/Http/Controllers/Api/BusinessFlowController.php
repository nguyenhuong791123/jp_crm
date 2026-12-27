<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BusinessFlow;
use Illuminate\Http\Request;

class BusinessFlowController extends Controller
{
    public function index()
    {
        return response()->json(['status' => 'ok', 'data' => BusinessFlow::all()]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|unique:business_flows,code',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'lanes' => 'required|array',
            'steps' => 'required|array',
            'is_active' => 'boolean',
        ]);
        $validated['state_version'] = 1;
        $bf = BusinessFlow::create($validated);
        return response()->json(['status' => 'ok', 'data' => $bf], 201);
    }

    public function show(int $id)
    {
        $bf = BusinessFlow::findOrFail($id);
        return response()->json(['status' => 'ok', 'data' => $bf, 'state_version' => $bf->state_version]);
    }

    public function update(Request $request, int $id)
    {
        $bf = BusinessFlow::findOrFail($id);
        $request->validate(['state_version' => 'required|integer']);
        if ((int)$request->state_version !== $bf->state_version) {
            return response()->json(['status' => 'error', 'error' => ['code' => 'CONFLICT', 'message' => '競合しています']], 409);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:100',
            'description' => 'nullable|string',
            'lanes' => 'sometimes|array',
            'steps' => 'sometimes|array',
            'is_active' => 'boolean',
        ]);
        $validated['state_version'] = $bf->state_version + 1;
        $bf->update($validated);
        return response()->json(['status' => 'ok', 'data' => $bf->fresh()]);
    }

    public function destroy(int $id)
    {
        BusinessFlow::findOrFail($id)->delete();
        return response()->json(['status' => 'ok']);
    }
}