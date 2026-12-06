<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebhookAuthTest extends TestCase
{
    use MakesWorkflows, RefreshDatabase;

    public function test_wrong_key_returns_401(): void
    {
        $owner = $this->makeUser();
        $workflow = $this->makeWorkflow($owner, ['nodes' => []]);
        $this->makeWebhookTrigger($workflow);

        $this->postJson('/webhooks/wrong-key', ['order' => ['total' => 10]])
            ->assertStatus(401);
    }

    public function test_correct_key_runs_workflow_and_returns_202_with_run(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);

        $owner = $this->makeUser();
        $workflow = $this->makeWorkflow($owner, [
            'nodes' => [
                ['id' => 'n1', 'type' => 'transform', 'app' => 'core', 'label' => 'Map total', 'config' => ['mapping' => ['total' => '{{order.total}}']]],
                ['id' => 'n2', 'type' => 'webhook_response', 'app' => 'core', 'label' => 'Reply', 'config' => ['body' => 'total is {{total}}']],
            ],
        ]);
        $this->makeWebhookTrigger($workflow);

        $response = $this->postJson('/webhooks/test-key-123', ['order' => ['total' => 250]]);

        $response->assertStatus(202)
            ->assertJsonStructure(['run_id', 'status', 'response'])
            ->assertJson(['status' => 'success', 'response' => 'total is 250']);

        $this->assertDatabaseHas('runs', [
            'id' => $response->json('run_id'),
            'workflow_id' => $workflow->id,
            'trigger_type' => 'webhook',
            'status' => 'success',
        ]);

        $this->assertDatabaseCount('run_steps', 2);
    }

    public function test_paused_workflow_returns_404(): void
    {
        $owner = $this->makeUser();
        $workflow = $this->makeWorkflow($owner, ['nodes' => []], status: 'paused');
        $this->makeWebhookTrigger($workflow);

        $this->postJson('/webhooks/test-key-123', [])
            ->assertStatus(404);

        $this->assertDatabaseCount('runs', 0);
    }
}
