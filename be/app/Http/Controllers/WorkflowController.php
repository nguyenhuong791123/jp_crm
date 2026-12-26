<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\Workflow;
use App\Models\WorkflowState;
use App\Models\WorkflowTransition;
use Illuminate\Http\Request;

class WorkflowController extends Controller
{
    public function index()
    {
        $workflows = Workflow::with(['states', 'transitions'])->get();
        return ApiResponse::success($workflows);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|unique:workflows,code',
            'name' => 'required|string',
            'module' => 'required|string',
        ]);
        $workflow = Workflow::create(array_merge($validated, ['is_active' => true, 'state_version' => 1]));
        return ApiResponse::success($workflow, 'ワークフローを作成しました', 201);
    }

    public function show(string $id)
    {
        $workflow = Workflow::with(['states', 'transitions'])->findOrFail($id);
        return ApiResponse::success($workflow);
    }

    public function update(Request $request, string $id)
    {
        $workflow = Workflow::findOrFail($id);
        $workflow->update($request->only(['name', 'module', 'is_active']));

        if ($request->has('states')) {
            WorkflowState::where('workflow_id', $id)->delete();
            foreach ($request->input('states') as $s) {
                WorkflowState::create(array_merge($s, ['workflow_id' => $id]));
            }
        }
        if ($request->has('transitions')) {
            WorkflowTransition::where('workflow_id', $id)->delete();
            foreach ($request->input('transitions') as $t) {
                WorkflowTransition::create(array_merge($t, ['workflow_id' => $id]));
            }
        }

        return ApiResponse::success($workflow->fresh(['states', 'transitions']), 'ワークフローを更新しました');
    }

    public function destroy(string $id)
    {
        Workflow::findOrFail($id)->delete();
        return ApiResponse::success(null, 'ワークフローを削除しました');
    }

    public function transitions(string $workflowId)
    {
        $transitions = WorkflowTransition::where('workflow_id', $workflowId)->get();
        return ApiResponse::success($transitions);
    }
}