<?php

namespace Tests\Feature;

use App\Models\DemoOrder;
use App\Services\WorkflowEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RunsUiTest extends TestCase
{
    use MakesWorkflows, RefreshDatabase;

    public function test_runs_index_lists_runs_and_filters_by_status(): void
    {
        $owner = $this->makeUser();
        $workflow = $this->makeWorkflow($owner, [
            'nodes' => [
                ['id' => 'n1', 'type' => 'transform', 'app' => 'core', 'label' => 'T', 'config' => ['mapping' => ['x' => '1']]],
            ],
        ]);

        $engine = app(WorkflowEngine::class);
        $engine->run($workflow, [], 'manual');
        $engine->run($workflow, [], 'manual');

        $this->actingAs($owner)->get('/runs')
            ->assertOk()
            ->assertSee($workflow->name)
            ->assertSee('ناجح');

        $this->actingAs($owner)->get('/runs?status=failed')
            ->assertOk()
            ->assertSee('لا توجد تشغيلات بعد.');
    }

    public function test_run_detail_shows_step_timeline(): void
    {
        $owner = $this->makeUser();
        $workflow = $this->makeWorkflow($owner, [
            'nodes' => [
                ['id' => 'n1', 'type' => 'transform', 'app' => 'core', 'label' => 'T', 'config' => ['mapping' => ['x' => '1']]],
            ],
        ]);

        $run = app(WorkflowEngine::class)->run($workflow, ['a' => 1], 'manual');

        $this->actingAs($owner)->get('/runs/'.$run->id)
            ->assertOk()
            ->assertSee('خطوات التنفيذ')
            ->assertSee('n1')
            ->assertSee('v1');
    }

    public function test_manual_run_route_redirects_to_run_detail(): void
    {
        $owner = $this->makeUser();
        $workflow = $this->makeWorkflow($owner, ['nodes' => []]);

        $response = $this->actingAs($owner)->postJson('/workflows/'.$workflow->id.'/run', ['payload' => []]);

        $response->assertRedirect();
        $this->assertDatabaseHas('runs', ['workflow_id' => $workflow->id, 'trigger_type' => 'manual']);
    }

    public function test_demo_events_page_renders(): void
    {
        $owner = $this->makeUser();
        DemoOrder::create(['order_number' => 'ORD-1', 'customer_name' => 'Sara', 'total' => 120, 'status' => 'paid']);

        $this->actingAs($owner)->get('/demo/events')
            ->assertOk()
            ->assertSee('order.created')
            ->assertSee('ORD-1');
    }
}
