<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowVersion;
use Illuminate\Support\Str;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VersioningTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    protected function definitionWithNodes(): array
    {
        return [
            'trigger' => ['type' => 'event', 'config' => ['event' => 'order.created']],
            'nodes' => [
                ['id' => 'n1', 'type' => 'email', 'app' => 'Email', 'label' => 'بريد', 'config' => ['to' => 'a@b.com', 'subject' => 's', 'body' => 'b']],
            ],
        ];
    }

    protected function makeWorkflow(User $owner, array $overrides = []): Workflow
    {
        $workflow = Workflow::create(array_merge([
            'user_id' => $owner->id,
            'name' => 'سير '.Str::random(6),
            'slug' => 'wf-'.Str::lower(Str::random(8)),
            'description' => null,
            'status' => 'draft',
            'definition' => ['trigger' => ['type' => 'manual', 'config' => []], 'nodes' => []],
            'version' => 1,
        ], $overrides));
        WorkflowVersion::create([
            'workflow_id' => $workflow->id,
            'version' => $workflow->version,
            'definition' => $workflow->definition,
            'created_by' => $owner->id,
        ]);
        return $workflow;
    }

    public function test_edit_increments_version_and_creates_version_row(): void
    {
        $admin = $this->admin();
        $workflow = $this->makeWorkflow($admin, ['name' => 'للإصدارات',
            'status' => 'draft',
            'version' => 1,
        ]);

        $response = $this->actingAs($admin)->put('/workflows/'.$workflow->id, [
            'name' => 'للإصدارات المعدّلة',
            'description' => 'وصف جديد',
            'status' => 'active',
            'definition' => json_encode($this->definitionWithNodes(), JSON_UNESCAPED_UNICODE),
        ]);

        $response->assertRedirect('/workflows/'.$workflow->id);

        $workflow->refresh();
        $this->assertSame(2, $workflow->version);
        $this->assertSame('active', $workflow->status);
        $this->assertSame('order.created', $workflow->definition['trigger']['config']['event']);

        $this->assertSame(2, $workflow->versions()->count());
        $v2 = WorkflowVersion::where('workflow_id', $workflow->id)->where('version', 2)->first();
        $this->assertNotNull($v2);
        $this->assertSame('order.created', $v2->definition['trigger']['config']['event']);

        // Trigger row synced from the new definition.
        $this->assertSame('event', $workflow->triggers()->first()->type);
        $this->assertSame('order.created', $workflow->triggers()->first()->config['event']);
    }

    public function test_edit_without_definition_keeps_existing_definition_but_still_versions(): void
    {
        $admin = $this->admin();
        $workflow = $this->makeWorkflow($admin, ['name' => 'بدون تعريف',
            'definition' => $this->definitionWithNodes(),
            'version' => 1,
        ]);

        $this->actingAs($admin)->put('/workflows/'.$workflow->id, [
            'name' => 'بدون تعريف',
            'status' => 'draft',
        ])->assertRedirect();

        $workflow->refresh();
        $this->assertSame(2, $workflow->version);
        $this->assertSame('order.created', $workflow->definition['trigger']['config']['event']);
        $this->assertSame(2, $workflow->versions()->count());
    }

    public function test_export_import_roundtrip_preserves_definition(): void
    {
        $admin = $this->admin();
        $definition = $this->definitionWithNodes();
        $workflow = $this->makeWorkflow($admin, ['name' => 'للتصدير',
            'description' => 'وصف التصدير',
            'definition' => $definition,
            'version' => 3,
        ]);

        $export = $this->actingAs($admin)->get('/workflows/'.$workflow->id.'/export');
        $export->assertOk();
        $exported = $export->json();
        $this->assertSame('للتصدير', $exported['name']);
        $this->assertSame($definition, $exported['definition']);
        $this->assertSame(3, $exported['version']);

        // Import the exported JSON as a new draft workflow.
        $import = $this->actingAs($admin)->post('/workflows/import', [
            'import_json' => $export->getContent(),
        ]);
        $import->assertRedirect();

        $imported = Workflow::where('name', 'للتصدير')->where('id', '!=', $workflow->id)->first();
        $this->assertNotNull($imported);
        $this->assertSame('draft', $imported->status);
        $this->assertSame(1, $imported->version);
        $this->assertSame($definition, $imported->definition);
        $this->assertSame('event', $imported->triggers()->first()->type);
    }

    public function test_import_rejects_invalid_json(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post('/workflows/import', [
            'import_json' => '{"name": "بدون تعريف"}',
        ]);

        $response->assertSessionHasErrors('import_json');
        $this->assertDatabaseMissing('workflows', ['name' => 'بدون تعريف']);
    }
}
