<?php

namespace App\Http\Controllers;

use App\Models\Run;
use App\Models\Workflow;
use App\Services\WorkflowEngine;
use Illuminate\Http\Request;

class RunController extends Controller
{
    public function index(Request $request)
    {
        $runs = Run::with('workflow')
            ->when($request->filled('workflow_id'), fn ($q) => $q->where('workflow_id', $request->workflow_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('started_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('started_at', '<=', $request->to))
            ->latest('started_at')
            ->paginate(20)
            ->withQueryString();

        return view('runs.index', [
            'runs' => $runs,
            'workflows' => Workflow::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Run $run)
    {
        $run->load(['workflow', 'steps' => fn ($q) => $q->orderBy('id')]);

        return view('runs.show', ['run' => $run]);
    }

    /** Manual run (auth + role admin/editor). */
    public function run(Request $request, Workflow $workflow, WorkflowEngine $engine)
    {
        $payload = $request->input('payload', []);
        $payload = is_array($payload) ? $payload : [];

        $run = $engine->run($workflow, $payload, 'manual');

        return redirect()
            ->route('runs.show', $run)
            ->with('success', 'تم تشغيل سير العمل «'.$workflow->name.'» — الحالة: '.$run->status);
    }
}
