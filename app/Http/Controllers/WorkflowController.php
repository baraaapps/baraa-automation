<?php

namespace App\Http\Controllers;

use App\Models\Trigger;
use App\Models\Workflow;
use App\Models\WorkflowVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WorkflowController extends Controller
{
    /** Index: search by name + status filter. */
    public function index(Request $request)
    {
        $query = Workflow::withCount('runs')->with('user')->latest();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        if ($request->filled('status') && in_array($request->status, ['active', 'paused', 'draft'], true)) {
            $query->where('status', $request->status);
        }

        $workflows = $query->paginate(15)->withQueryString();

        return view('workflows.index', compact('workflows'));
    }

    public function create()
    {
        return view('workflows.create');
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->canDo('workflows.build'), 403);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,paused,draft',
            'trigger_type' => 'nullable|in:webhook,schedule,manual,event',
            'trigger_config' => 'nullable|string',
            'definition' => 'nullable|string',
        ]);

        $definition = $this->definitionFromRequest($request, $data);

        $workflow = Workflow::create([
            'user_id' => $request->user()->id,
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? 'draft',
            'definition' => $definition,
            'version' => 1,
        ]);

        $this->recordVersion($workflow, $definition);
        $this->syncTrigger($workflow, $definition);

        return redirect()->route('workflows.show', $workflow)
            ->with('success', 'تم إنشاء سير العمل بنجاح.');
    }

    public function show(Workflow $workflow)
    {
        $workflow->load(['versions' => fn ($q) => $q->latest(), 'triggers', 'user']);
        $runs = $workflow->runs()->latest()->limit(10)->get();

        return view('workflows.show', compact('workflow', 'runs'));
    }

    public function edit(Workflow $workflow)
    {
        return view('workflows.edit', compact('workflow'));
    }

    public function update(Request $request, Workflow $workflow)
    {
        abort_unless($request->user()->canDo('workflows.build'), 403);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,paused,draft',
            'trigger_type' => 'nullable|in:webhook,schedule,manual,event',
            'trigger_config' => 'nullable|string',
            'definition' => 'nullable|string',
        ]);

        $definition = $this->definitionFromRequest($request, $data, $workflow->definition);

        $workflow->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'status' => $data['status'] ?? $workflow->status,
            'definition' => $definition,
            'version' => $workflow->version + 1,
        ]);

        $this->recordVersion($workflow->fresh(), $definition);
        $this->syncTrigger($workflow->fresh(), $definition);

        return redirect()->route('workflows.show', $workflow)
            ->with('success', 'تم حفظ التعديلات وإنشاء نسخة جديدة (الإصدار '.$workflow->version.').');
    }

    public function destroy(Request $request, Workflow $workflow)
    {
        // Only admin OR the workflow owner may delete.
        if (! $request->user()->isAdmin() && $workflow->user_id !== $request->user()->id) {
            abort(403, 'لا يمكنك حذف سير عمل لا تملكه.');
        }

        $workflow->delete();

        return redirect()->route('workflows.index')
            ->with('success', 'تم حذف سير العمل.');
    }

    public function duplicate(Request $request, Workflow $workflow)
    {
        abort_unless($request->user()->canDo('workflows.build'), 403);

        $copy = Workflow::create([
            'user_id' => $request->user()->id,
            'name' => $workflow->name.' (نسخة)',
            'slug' => $this->uniqueSlug($workflow->name.' نسخة'),
            'description' => $workflow->description,
            'status' => 'draft',
            'definition' => $workflow->definition,
            'version' => 1,
        ]);

        $this->recordVersion($copy, $copy->definition ?? $this->defaultDefinition());
        $this->syncTrigger($copy, $copy->definition ?? $this->defaultDefinition());

        return redirect()->route('workflows.show', $copy)
            ->with('success', 'تم نسخ سير العمل كمسودة جديدة.');
    }

    public function toggle(Request $request, Workflow $workflow)
    {
        abort_unless($request->user()->canDo('workflows.build'), 403);

        $warning = null;

        if ($workflow->status === 'active') {
            $workflow->update(['status' => 'paused']);
            $message = 'تم إيقاف سير العمل مؤقتًا.';
        } else {
            $nodes = $workflow->definition['nodes'] ?? [];
            if (empty($nodes)) {
                $warning = ' تنبيه: تم التفعيل بدون أي خطوات — أضف خطوات من المنشئ المرئي.';
            }
            $workflow->update(['status' => 'active']);
            $message = 'تم تفعيل سير العمل.'.($warning ?? '');
        }

        return redirect()->route('workflows.show', $workflow)->with('success', $message);
    }

    public function export(Workflow $workflow)
    {
        $payload = [
            'name' => $workflow->name,
            'description' => $workflow->description,
            'definition' => $workflow->definition,
            'version' => $workflow->version,
        ];

        return response()
            ->json($payload, 200, [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            ->header('Content-Disposition', 'attachment; filename="workflow-'.$workflow->slug.'-v'.$workflow->version.'.json"');
    }

    public function import(Request $request)
    {
        abort_unless($request->user()->canDo('workflows.build'), 403);

        $data = $request->validate([
            'import_json' => 'nullable|string',
            'import_file' => 'nullable|file|max:512',
        ]);

        $raw = $data['import_json'] ?? null;

        if ($request->hasFile('import_file')) {
            $raw = $request->file('import_file')->get();
        }

        if (blank($raw)) {
            return back()->withErrors(['import_json' => 'الصق JSON أو ارفع ملفًا للاستيراد.'])->withInput();
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded) || empty($decoded['name']) || ! isset($decoded['definition'])) {
            return back()->withErrors(['import_json' => 'ملف JSON غير صالح: يجب أن يحتوي على name و definition.'])->withInput();
        }

        $definition = $this->normalizeDefinition($decoded['definition']);

        $workflow = Workflow::create([
            'user_id' => $request->user()->id,
            'name' => $decoded['name'],
            'slug' => $this->uniqueSlug($decoded['name']),
            'description' => $decoded['description'] ?? null,
            'status' => 'draft',
            'definition' => $definition,
            'version' => 1,
        ]);

        $this->recordVersion($workflow, $definition);
        $this->syncTrigger($workflow, $definition);

        return redirect()->route('workflows.show', $workflow)
            ->with('success', 'تم استيراد سير العمل كمسودة.');
    }

    /** Visual builder page. */
    public function builder(Workflow $workflow)
    {
        return view('workflows.builder', compact('workflow'));
    }

    /** Save definition from the builder (JSON). Creates a new version. */
    public function updateDefinition(Request $request, Workflow $workflow)
    {
        abort_unless($request->user()->canDo('workflows.build'), 403);

        $data = $request->validate([
            'definition' => 'required|array',
            'definition.trigger' => 'required|array',
            'definition.trigger.type' => 'required|in:webhook,schedule,manual,event',
            'definition.nodes' => 'nullable|array',
        ]);

        $definition = $this->normalizeDefinition($data['definition']);

        $workflow->update([
            'definition' => $definition,
            'version' => $workflow->version + 1,
        ]);

        $this->recordVersion($workflow->fresh(), $definition);
        $this->syncTrigger($workflow->fresh(), $definition);

        if ($request->expectsJson() || $request->isJson()) {
            return response()->json(['ok' => true, 'version' => $workflow->version]);
        }

        return redirect()->route('workflows.builder', $workflow)
            ->with('success', 'تم حفظ التعريف وإنشاء الإصدار '.$workflow->version.'.');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /** Empty definition: manual trigger, no nodes. */
    public static function defaultDefinition(): array
    {
        return [
            'trigger' => ['type' => 'manual', 'config' => []],
            'nodes' => [],
        ];
    }

    /** Normalize any definition into the agreed node schema. */
    public function normalizeDefinition(mixed $definition): array
    {
        if (is_string($definition)) {
            $definition = json_decode($definition, true);
        }

        if (! is_array($definition)) {
            return self::defaultDefinition();
        }

        $trigger = $definition['trigger'] ?? ['type' => 'manual', 'config' => []];
        if (! is_array($trigger) || ! in_array($trigger['type'] ?? null, ['webhook', 'schedule', 'manual', 'event'], true)) {
            $trigger = ['type' => 'manual', 'config' => []];
        }
        $trigger['config'] = is_array($trigger['config'] ?? null) ? $trigger['config'] : [];

        $nodes = is_array($definition['nodes'] ?? null) ? array_values($definition['nodes']) : [];

        return ['trigger' => $trigger, 'nodes' => $nodes];
    }

    /**
     * Build the definition for store/update from the form:
     * a pasted definition JSON wins; otherwise trigger fields build it.
     */
    protected function definitionFromRequest(Request $request, array $data, ?array $existing = null): array
    {
        if (! empty($data['definition'])) {
            return $this->normalizeDefinition($data['definition']);
        }

        $definition = $existing ?? self::defaultDefinition();

        if (! empty($data['trigger_type'])) {
            $config = [];
            if (! empty($data['trigger_config'])) {
                $config = json_decode($data['trigger_config'], true) ?? [];
            }
            $definition['trigger'] = ['type' => $data['trigger_type'], 'config' => $config];
        }

        return $this->normalizeDefinition($definition);
    }

    /** Create a WorkflowVersion row for the workflow's current version. */
    protected function recordVersion(Workflow $workflow, array $definition): void
    {
        WorkflowVersion::create([
            'workflow_id' => $workflow->id,
            'version' => $workflow->version,
            'definition' => $definition,
            'created_by' => auth()->id(),
        ]);
    }

    /**
     * Sync the Trigger row from definition.trigger.
     * Keeps exactly one trigger row per workflow; a webhook trigger
     * keeps its existing key when re-saved, otherwise a fresh key
     * 'wh_'.bin2hex(random_bytes(16)) is generated.
     */
    protected function syncTrigger(Workflow $workflow, array $definition): void
    {
        $triggerDef = $definition['trigger'] ?? ['type' => 'manual', 'config' => []];
        $type = $triggerDef['type'];
        $config = $triggerDef['config'] ?? [];

        $existing = $workflow->triggers()->first();

        $webhookKey = null;
        if ($type === 'webhook') {
            $webhookKey = ($existing && $existing->type === 'webhook' && $existing->webhook_key)
                ? $existing->webhook_key
                : 'wh_'.bin2hex(random_bytes(16));
        }

        $workflow->triggers()->delete();

        Trigger::create([
            'workflow_id' => $workflow->id,
            'type' => $type,
            'config' => $config,
            'webhook_key' => $webhookKey,
        ]);
    }

    /** Unique slug; Arabic names slug to '' so fall back to a random slug. */
    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'workflow-'.Str::lower(Str::random(6));
        $slug = $base;
        $i = 2;

        while (Workflow::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
