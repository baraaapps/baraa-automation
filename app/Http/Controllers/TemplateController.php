<?php

namespace App\Http\Controllers;

use App\Models\Template;
use App\Models\Workflow;
use App\Models\WorkflowVersion;
use App\Models\Trigger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TemplateController extends Controller
{
    public function index()
    {
        $templates = Template::orderBy('category')->orderBy('name')->get();

        return view('templates.index', compact('templates'));
    }

    public function show(Template $template)
    {
        return view('templates.show', compact('template'));
    }

    /** Create a draft workflow copy from the template and open the builder. */
    public function use(Request $request, Template $template)
    {
        abort_unless($request->user()->canDo('workflows.build'), 403);

        $definition = $template->definition ?? WorkflowController::defaultDefinition();

        $workflow = Workflow::create([
            'user_id' => $request->user()->id,
            'name' => $template->name,
            'slug' => $this->uniqueSlug($template->name),
            'description' => $template->description,
            'status' => 'draft',
            'definition' => $definition,
            'version' => 1,
        ]);

        WorkflowVersion::create([
            'workflow_id' => $workflow->id,
            'version' => 1,
            'definition' => $definition,
            'created_by' => $request->user()->id,
        ]);

        $triggerDef = $definition['trigger'] ?? ['type' => 'manual', 'config' => []];
        Trigger::create([
            'workflow_id' => $workflow->id,
            'type' => $triggerDef['type'] ?? 'manual',
            'config' => $triggerDef['config'] ?? [],
            'webhook_key' => ($triggerDef['type'] ?? null) === 'webhook'
                ? 'wh_'.bin2hex(random_bytes(16))
                : null,
        ]);

        return redirect()->route('workflows.builder', $workflow)
            ->with('success', 'تم إنشاء سير عمل جديد من القالب — عدّل الخطوات ثم احفظ.');
    }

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
