<?php

namespace Tests\Feature;

use App\Models\Template;
use App\Models\User;
use App\Models\Workflow;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_exactly_six_templates(): void
    {
        $this->seed(TemplateSeeder::class);

        $this->assertSame(6, Template::count());

        $names = Template::pluck('name')->all();
        $this->assertContains('طلب جديد ← إشعار بريدي', $names);
        $this->assertContains('ويبهوك ← تحويل ← إعادة إرسال HTTP', $names);
        $this->assertContains('تقرير يومي مجدول بالبريد', $names);
        $this->assertContains('نموذج ← سجل داخلي', $names);
        $this->assertContains('طلب ← تأخير ← بريد متابعة', $names);
        $this->assertContains('تنبيه عند فشل تشغيل', $names);
    }

    public function test_template_definitions_follow_node_schema(): void
    {
        $this->seed(TemplateSeeder::class);

        foreach (Template::all() as $template) {
            $definition = $template->definition;
            $this->assertIsArray($definition);
            $this->assertArrayHasKey('trigger', $definition);
            $this->assertContains($definition['trigger']['type'], ['webhook', 'schedule', 'manual', 'event']);
            $this->assertIsArray($definition['trigger']['config'] ?? null);
            $this->assertIsArray($definition['nodes']);
            $this->assertNotEmpty($definition['nodes'], $template->name.' has no nodes');

            foreach ($definition['nodes'] as $node) {
                $this->assertContains($node['type'], ['http', 'email', 'transform', 'condition', 'delay', 'loop', 'notify', 'webhook_response']);
                $this->assertIsArray($node['config']);
                if ($node['type'] === 'condition') {
                    $this->assertArrayHasKey('true_nodes', $node);
                    $this->assertArrayHasKey('false_nodes', $node);
                }
                if ($node['type'] === 'loop') {
                    $this->assertArrayHasKey('sub_nodes', $node);
                }
            }
        }

        // Spot checks on the required shapes.
        $daily = Template::where('name', 'تقرير يومي مجدول بالبريد')->first();
        $this->assertSame('0 9 * * *', $daily->definition['trigger']['config']['cron']);
        $this->assertSame('Asia/Riyadh', $daily->definition['trigger']['config']['timezone']);

        $followup = Template::where('name', 'طلب ← تأخير ← بريد متابعة')->first();
        $this->assertSame(3600, $followup->definition['nodes'][0]['config']['seconds']);
        $this->assertSame('>', $followup->definition['nodes'][1]['config']['operator']);
        $this->assertCount(1, $followup->definition['nodes'][1]['true_nodes']);

        $failure = Template::where('name', 'تنبيه عند فشل تشغيل')->first();
        $this->assertSame('run.failed', $failure->definition['trigger']['config']['event']);
        $this->assertSame(['email', 'notify'], array_column($failure->definition['nodes'], 'type'));
    }

    public function test_templates_index_and_show_render(): void
    {
        $this->seed(TemplateSeeder::class);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/templates')->assertOk()->assertSee('طلب جديد ← إشعار بريدي');
        $template = Template::first();
        $this->actingAs($admin)->get('/templates/'.$template->id)->assertOk()->assertSee($template->name);
    }

    public function test_use_template_creates_draft_workflow_and_redirects_to_builder(): void
    {
        $this->seed(TemplateSeeder::class);
        $admin = User::factory()->create(['role' => 'admin']);
        $template = Template::where('name', 'طلب جديد ← إشعار بريدي')->first();

        $response = $this->actingAs($admin)->post('/templates/'.$template->id.'/use');

        $workflow = Workflow::where('name', $template->name)->first();
        $this->assertNotNull($workflow);
        $response->assertRedirect('/workflows/'.$workflow->id.'/builder');

        $this->assertSame('draft', $workflow->status);
        $this->assertSame(1, $workflow->version);
        $this->assertSame($template->definition, $workflow->definition);
        $this->assertSame(1, $workflow->versions()->count());
        $this->assertSame('event', $workflow->triggers()->first()->type);
        $this->assertSame('order.created', $workflow->triggers()->first()->config['event']);
    }

    public function test_viewer_cannot_use_template(): void
    {
        $this->seed(TemplateSeeder::class);
        $viewer = User::factory()->create(['role' => 'viewer']);
        $template = Template::first();

        $this->actingAs($viewer)->post('/templates/'.$template->id.'/use')->assertForbidden();
        $this->assertSame(0, Workflow::count());
    }
}
