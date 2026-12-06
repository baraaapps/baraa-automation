<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowVersion;
use Illuminate\Support\Str;
use Database\Seeders\WorkflowSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuilderTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    protected function definition(): array
    {
        return [
            'trigger' => ['type' => 'webhook', 'config' => []],
            'nodes' => [
                ['id' => 'n1', 'type' => 'transform', 'app' => 'Transform', 'label' => 'تحويل', 'config' => ['mapping' => ['a' => '{{b}}']]],
                [
                    'id' => 'n2', 'type' => 'condition', 'app' => 'Condition', 'label' => 'شرط',
                    'config' => ['field' => 'order.total', 'operator' => '>', 'value' => '500'],
                    'true_nodes' => [
                        ['id' => 'n2a', 'type' => 'email', 'app' => 'Email', 'label' => 'بريد', 'config' => ['to' => 'a@b.com', 'subject' => 's', 'body' => 'b']],
                    ],
                    'false_nodes' => [],
                ],
                ['id' => 'n3', 'type' => 'loop', 'app' => 'Loop', 'label' => 'تكرار', 'config' => ['items' => '{{items}}'], 'sub_nodes' => []],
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

    public function test_builder_page_renders(): void
    {
        $admin = $this->admin();
        $workflow = $this->makeWorkflow($admin, ['name' => 'للباني']);

        $this->actingAs($admin)->get('/workflows/'.$workflow->id.'/builder')
            ->assertOk()
            ->assertSee('المنشئ المرئي')
            ->assertSee('لوحة العناصر')
            ->assertSee('معاينة JSON');
    }

    public function test_put_definition_saves_and_creates_version(): void
    {
        $admin = $this->admin();
        $workflow = $this->makeWorkflow($admin, ['name' => 'للباني',
            'version' => 1,
            'definition' => ['trigger' => ['type' => 'manual', 'config' => []], 'nodes' => []],
        ]);

        $response = $this->actingAs($admin)->putJson('/workflows/'.$workflow->id.'/definition', [
            'definition' => $this->definition(),
        ]);

        $response->assertOk()->assertJson(['ok' => true, 'version' => 2]);

        $workflow->refresh();
        $this->assertSame(2, $workflow->version);
        $this->assertSame('webhook', $workflow->definition['trigger']['type']);
        $this->assertCount(3, $workflow->definition['nodes']);
        $this->assertSame(2, $workflow->versions()->count());

        // Webhook trigger row created with a fresh key.
        $trigger = $workflow->triggers()->first();
        $this->assertSame('webhook', $trigger->type);
        $this->assertStringStartsWith('wh_', $trigger->webhook_key);
    }

    public function test_put_definition_validates_shape(): void
    {
        $admin = $this->admin();
        $workflow = $this->makeWorkflow($admin, ['name' => 'للباني']);

        $this->actingAs($admin)->putJson('/workflows/'.$workflow->id.'/definition', [
            'definition' => ['trigger' => ['type' => 'bogus', 'config' => []], 'nodes' => []],
        ])->assertStatus(422);

        $this->assertSame(1, $workflow->fresh()->version);
    }

    public function test_definition_json_shape_is_valid_node_schema(): void
    {
        $admin = $this->admin();
        $workflow = $this->makeWorkflow($admin, ['name' => 'للباني']);

        $this->actingAs($admin)->putJson('/workflows/'.$workflow->id.'/definition', [
            'definition' => $this->definition(),
        ])->assertOk();

        $saved = $workflow->fresh()->definition;
        $this->assertSame('webhook', $saved['trigger']['type']);
        $this->assertSame(['transform', 'condition', 'loop'], array_column($saved['nodes'], 'type'));
        $condition = $saved['nodes'][1];
        $this->assertArrayHasKey('true_nodes', $condition);
        $this->assertArrayHasKey('false_nodes', $condition);
        $this->assertSame('email', $condition['true_nodes'][0]['type']);
        $this->assertArrayHasKey('sub_nodes', $saved['nodes'][2]);
    }

    public function test_viewer_cannot_open_builder_or_save_definition(): void
    {
        $admin = $this->admin();
        $viewer = User::factory()->create(['role' => 'viewer']);
        $workflow = $this->makeWorkflow($admin, ['name' => 'للباني']);

        $this->actingAs($viewer)->get('/workflows/'.$workflow->id.'/builder')->assertForbidden();
        $this->actingAs($viewer)->putJson('/workflows/'.$workflow->id.'/definition', [
            'definition' => $this->definition(),
        ])->assertForbidden();
    }

    public function test_workflow_seeder_creates_five_demo_workflows(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@baraaapps.com']);
        $this->seed(WorkflowSeeder::class);

        $this->assertSame(5, Workflow::count());

        $slugs = Workflow::pluck('slug')->all();
        foreach (['new-order-notify', 'daily-sales-report', 'customer-sync', 'draft-playground', 'failing-forwarder'] as $slug) {
            $this->assertContains($slug, $slugs);
        }

        $failing = Workflow::where('slug', 'failing-forwarder')->first();
        $this->assertSame('active', $failing->status);
        $this->assertSame('https://invalid.local/hook', $failing->definition['nodes'][0]['config']['url']);
        $this->assertSame('webhook', $failing->triggers()->first()->type);
        $this->assertSame(1, $failing->versions()->count());
        $this->assertSame($admin->id, $failing->user_id);

        $report = Workflow::where('slug', 'daily-sales-report')->first();
        $this->assertSame('0 8 * * *', $report->definition['trigger']['config']['cron']);
        $this->assertSame('paused', Workflow::where('slug', 'customer-sync')->first()->status);
        $this->assertSame('draft', Workflow::where('slug', 'draft-playground')->first()->status);
    }
}
