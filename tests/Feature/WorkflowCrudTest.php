<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowVersion;
use Illuminate\Support\Str;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    protected function editor(): User
    {
        return User::factory()->create(['role' => 'editor']);
    }

    protected function viewer(): User
    {
        return User::factory()->create(['role' => 'viewer']);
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

    public function test_admin_can_create_workflow_with_default_definition(): void
    {
        $response = $this->actingAs($this->admin())->post('/workflows', [
            'name' => 'سير تجريبي',
            'description' => 'وصف تجريبي',
        ]);

        $response->assertRedirect();

        $workflow = Workflow::where('name', 'سير تجريبي')->first();
        $this->assertNotNull($workflow);
        $this->assertSame('draft', $workflow->status);
        $this->assertSame(1, $workflow->version);
        $this->assertSame('manual', $workflow->definition['trigger']['type']);
        $this->assertSame([], $workflow->definition['nodes']);
        $this->assertSame(1, $workflow->versions()->count());
        $this->assertSame(1, $workflow->triggers()->count());
        $this->assertSame('manual', $workflow->triggers()->first()->type);
    }

    public function test_create_with_webhook_trigger_generates_webhook_key(): void
    {
        $this->actingAs($this->admin())->post('/workflows', [
            'name' => 'ويبهوك تجريبي',
            'trigger_type' => 'webhook',
        ]);

        $workflow = Workflow::where('name', 'ويبهوك تجريبي')->first();
        $trigger = $workflow->triggers()->first();
        $this->assertSame('webhook', $trigger->type);
        $this->assertNotNull($trigger->webhook_key);
        $this->assertStringStartsWith('wh_', $trigger->webhook_key);
        $this->assertSame(35, strlen($trigger->webhook_key));
    }

    public function test_viewer_cannot_create_workflow(): void
    {
        $response = $this->actingAs($this->viewer())->post('/workflows', [
            'name' => 'ممنوع',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('workflows', ['name' => 'ممنوع']);
    }

    public function test_editor_can_create_but_viewer_can_only_read(): void
    {
        $this->actingAs($this->editor())->post('/workflows', ['name' => 'من المحرر']);
        $this->assertDatabaseHas('workflows', ['name' => 'من المحرر']);

        $workflow = Workflow::first();

        $this->actingAs($this->viewer())->get('/workflows')->assertOk();
        $this->actingAs($this->viewer())->get('/workflows/'.$workflow->id)->assertOk();
        $this->actingAs($this->viewer())->get('/workflows/'.$workflow->id.'/edit')->assertForbidden();
    }

    public function test_index_search_and_status_filter(): void
    {
        $admin = $this->admin();
        $this->makeWorkflow($admin, ['name' => 'ألفا النشط', 'status' => 'active']);
        $this->makeWorkflow($admin, ['name' => 'بيتا المسودة', 'status' => 'draft']);

        $response = $this->actingAs($admin)->get('/workflows?search=ألفا');
        $response->assertOk()->assertSee('ألفا النشط')->assertDontSee('بيتا المسودة');

        $response = $this->actingAs($admin)->get('/workflows?status=draft');
        $response->assertOk()->assertSee('بيتا المسودة')->assertDontSee('ألفا النشط');
    }

    public function test_show_displays_trigger_and_versions(): void
    {
        $admin = $this->admin();
        $workflow = $this->makeWorkflow($admin, ['name' => 'للعرض',
            'definition' => ['trigger' => ['type' => 'event', 'config' => ['event' => 'order.created']], 'nodes' => []],
        ]);

        $response = $this->actingAs($admin)->get('/workflows/'.$workflow->id);

        $response->assertOk()->assertSee('للعرض')->assertSee('الإصدار 1');
    }

    public function test_editor_cannot_delete_admins_workflow(): void
    {
        $admin = $this->admin();
        $workflow = $this->makeWorkflow($admin, ['name' => 'ملك المدير']);

        $response = $this->actingAs($this->editor())->delete('/workflows/'.$workflow->id);

        $response->assertForbidden();
        $this->assertDatabaseHas('workflows', ['id' => $workflow->id]);
    }

    public function test_owner_editor_can_delete_own_workflow_and_admin_can_delete_any(): void
    {
        $editor = $this->editor();
        $own = $this->makeWorkflow($editor, ['name' => 'ملكي']);

        $this->actingAs($editor)->delete('/workflows/'.$own->id)->assertRedirect();
        $this->assertDatabaseMissing('workflows', ['id' => $own->id]);

        $admin = $this->admin();
        $other = $this->makeWorkflow($editor, ['name' => 'آخر']);
        $this->actingAs($admin)->delete('/workflows/'.$other->id)->assertRedirect();
        $this->assertDatabaseMissing('workflows', ['id' => $other->id]);
    }

    public function test_duplicate_creates_draft_copy(): void
    {
        $admin = $this->admin();
        $workflow = $this->makeWorkflow($admin, ['name' => 'الأصل',
            'status' => 'active',
            'definition' => ['trigger' => ['type' => 'manual', 'config' => []], 'nodes' => []],
        ]);

        $response = $this->actingAs($admin)->post('/workflows/'.$workflow->id.'/duplicate');

        $response->assertRedirect();
        $copy = Workflow::where('name', 'الأصل (نسخة)')->first();
        $this->assertNotNull($copy);
        $this->assertSame('draft', $copy->status);
        $this->assertSame(1, $copy->version);
        $this->assertNotSame($workflow->id, $copy->id);
    }

    public function test_toggle_switches_active_and_paused(): void
    {
        $admin = $this->admin();
        $workflow = $this->makeWorkflow($admin, ['status' => 'active',
            'definition' => ['trigger' => ['type' => 'manual', 'config' => []], 'nodes' => []],
        ]);

        $this->actingAs($admin)->post('/workflows/'.$workflow->id.'/toggle');
        $this->assertSame('paused', $workflow->fresh()->status);

        $this->actingAs($admin)->post('/workflows/'.$workflow->id.'/toggle');
        $this->assertSame('active', $workflow->fresh()->status);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/workflows')->assertRedirect('/login');
    }
}
