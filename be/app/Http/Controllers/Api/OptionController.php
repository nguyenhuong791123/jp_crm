<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OptionGroup;
use App\Models\OptionItem;
use Illuminate\Http\Request;

class OptionController extends Controller
{
    public function index()
    {
        $groups = OptionGroup::withCount('items')->get();
        return response()->json(['status' => 'ok', 'data' => $groups]);
    }

    public function show(int $groupId)
    {
        $group = OptionGroup::with('items')->findOrFail($groupId);
        return response()->json(['status' => 'ok', 'data' => $group]);
    }

    public function addItem(Request $request, int $groupId)
    {
        $group = OptionGroup::findOrFail($groupId);
        $validated = $request->validate([
            'code' => 'required|string|max:100',
            'label' => 'required|string|max:200',
            'sort_order' => 'integer',
            'is_default' => 'boolean',
        ]);
        $validated['group_id'] = $groupId;
        $validated['is_active'] = true;
        $validated['state_version'] = 1;
        $item = OptionItem::create($validated);
        return response()->json(['status' => 'ok', 'data' => $item], 201);
    }

    public function updateItem(Request $request, int $itemId)
    {
        $item = OptionItem::findOrFail($itemId);
        $request->validate(['state_version' => 'required|integer']);
        if ((int)$request->state_version !== $item->state_version) {
            return response()->json(['status' => 'error', 'error' => ['code' => 'CONFLICT', 'message' => '競合しています']], 409);
        }
        $validated = $request->validate([
            'label' => 'sometimes|string|max:200',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ]);
        $validated['state_version'] = $item->state_version + 1;
        $item->update($validated);
        return response()->json(['status' => 'ok', 'data' => $item->fresh()]);
    }

    public function deleteItem(int $itemId)
    {
        $item = OptionItem::findOrFail($itemId);
        // 使用中は無効化のみ
        $item->update(['is_active' => false, 'state_version' => $item->state_version + 1]);
        return response()->json(['status' => 'ok']);
    }
}