<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Workflow;
use App\Models\WorkflowState;
use App\Models\WorkflowTransition;
use Illuminate\Http\Request;

class WorkflowController extends Controller
{
    public function index()
    {
        $workflows = Workflow::with(['states', 'transitions'])->get();
        return response()->json(['status' => 'ok', 'data' => $workflows]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|unique:workflows,code',
            'name' => 'required|string|max:100',
            'module' => 'required|string|max:100',
            'is_active' => 'boolean',
        ]);
        $validated['state_version'] = 1;
        $wf = Workflow::create($validated);
        return response()->json(['status' => 'ok', 'data' => $wf], 201);
    }

    public function show(int $id)
    {
        $wf = Workflow::with(['states', 'transitions'])->findOrFail($id);
        return response()->json(['status' => 'ok', 'data' => $wf, 'state_version' => $wf->state_version]);
    }

    public function update(Request $request, int $id)
    {
        $wf = Workflow::findOrFail($id);
        $request->validate(['state_version' => 'required|integer']);
        if ((int)$request->state_version !== $wf->state_version) {
            return response()->json(['status' => 'error', 'error' => ['code' => 'CONFLICT', 'message' => '競合しています']], 409);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:100',
            'module' => 'sometimes|string|max:100',
            'is_active' => 'boolean',
            'states' => 'sometimes|array',
            'states.*.code' => 'required_with:states|string',
            'states.*.label' => 'required_with:states|string',
            'states.*.tone' => 'required_with:states|string',
            'states.*.kind' => 'required_with:states|string',
            'states.*.sort_order' => 'integer',
            'transitions' => 'sometimes|array',
            'transitions.*.from_state' => 'required_with:transitions|string',
            'transitions.*.to_state' => 'required_with:transitions|string',
            'transitions.*.action' => 'required_with:transitions|string',
            'transitions.*.actor_role' => 'required_with:transitions|string',
            'transitions.*.condition' => 'nullable|string',
        ]);

        $wf->update(array_merge(
            array_intersect_key($validated, array_flip(['name', 'module', 'is_active'])),
            ['state_version' => $wf->state_version + 1]
        ));

        if (isset($validated['states'])) {
            $wf->states()->delete();
            foreach ($validated['states'] as $s) {
                $wf->states()->create($s);
            }
        }
        if (isset($validated['transitions'])) {
            $wf->transitions()->delete();
            foreach ($validated['transitions'] as $t) {
                $wf->transitions()->create($t);
            }
        }

        return response()->json(['status' => 'ok', 'data' => $wf->fresh()->load(['states', 'transitions'])]);
    }

    public function destroy(int $id)
    {
        $wf = Workflow::findOrFail($id);
        $wf->states()->delete();
        $wf->transitions()->delete();
        $wf->delete();
        return response()->json(['status' => 'ok']);
    }

    public function states(int $id)
    {
        $wf = Workflow::findOrFail($id);
        return response()->json(['status' => 'ok', 'data' => $wf->states]);
    }

    public function transitions(int $id)
    {
        $wf = Workflow::findOrFail($id);
        return response()->json(['status' => 'ok', 'data' => $wf->transitions]);
    }
}