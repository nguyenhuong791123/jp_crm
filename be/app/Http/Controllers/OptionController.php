<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\OptionGroup;
use App\Models\OptionItem;
use Illuminate\Http\Request;

class OptionController extends Controller
{
    public function groups()
    {
        $groups = OptionGroup::with('items')->where('is_active', true)->get();
        return ApiResponse::success($groups);
    }

    public function items(string $groupCode)
    {
        $group = OptionGroup::where('code', $groupCode)->firstOrFail();
        $items = OptionItem::where('group_id', $group->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
        return ApiResponse::success($items);
    }

    public function createGroup(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|unique:option_groups,code',
            'name' => 'required|string',
            'description' => 'nullable|string',
        ]);
        $group = OptionGroup::create(array_merge($validated, ['is_active' => true, 'state_version' => 1]));
        return ApiResponse::success($group, '選択肢グループを作成しました', 201);
    }

    public function updateGroup(Request $request, string $groupId)
    {
        $group = OptionGroup::findOrFail($groupId);
        $group->update($request->only(['name', 'description', 'is_active']));
        return ApiResponse::success($group, '選択肢グループを更新しました');
    }

    public function createItem(Request $request, string $groupId)
    {
        $validated = $request->validate([
            'code' => 'required|string',
            'label' => 'required|string',
            'sort_order' => 'integer',
            'is_default' => 'boolean',
        ]);
        $item = OptionItem::create(array_merge($validated, [
            'group_id' => $groupId,
            'is_active' => true,
            'state_version' => 1,
        ]));
        return ApiResponse::success($item, '選択肢を追加しました', 201);
    }

    public function updateItem(Request $request, string $groupId, string $itemId)
    {
        $item = OptionItem::where('group_id', $groupId)->findOrFail($itemId);
        $item->update($request->only(['label', 'sort_order', 'is_active', 'is_default']));
        return ApiResponse::success($item, '選択肢を更新しました');
    }

    public function deleteItem(string $groupId, string $itemId)
    {
        $item = OptionItem::where('group_id', $groupId)->findOrFail($itemId);
        $item->update(['is_active' => false]);
        return ApiResponse::success(null, '選択肢を無効化しました');
    }
}