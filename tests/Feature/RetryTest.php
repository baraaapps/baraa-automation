<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\WorkflowEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RetryTest extends TestCase
{
    use MakesWorkflows, RefreshDatabase;

    public function test_http_node_retries_three_times_then_fails_run(): void
    {
        Setting::set('automation.retry_backoff_seconds', '0');

        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $owner = $this->makeUser();
        $workflow = $this->makeWorkflow($owner, [
            'nodes' => [
                ['id' => 'n1', 'type' => 'http', 'app' => 'http', 'label' => 'Call hook', 'config' => ['method' => 'POST', 'url' => 'https://invalid.local/hook', 'headers' => [], 'body' => '{}']],
                ['id' => 'n2', 'type' => 'transform', 'app' => 'core', 'label' => 'Never runs', 'config' => ['mapping' => ['x' => 'y']]],
            ],
        ]);

        $run = app(WorkflowEngine::class)->run($workflow, [], 'manual');

        $this->assertSame('failed', $run->status);
        $this->assertNotNull($run->finished_at);

        $steps = $run->steps()->orderBy('id')->get();
        $this->assertCount(1, $steps, 'execution must stop after the failed http node');
        $this->assertSame('failed', $steps[0]->status);
        $this->assertSame(3, $steps[0]->attempts, 'max_attempts default is 3');
        $this->assertNotNull($steps[0]->error);
    }

    public function test_http_node_succeeds_on_second_attempt(): void
    {
        Setting::set('automation.retry_backoff_seconds', '0');

        $calls = 0;
        Http::fake(function () use (&$calls) {
            $calls++;

            if ($calls < 2) {
                throw new ConnectionException('Connection refused');
            }

            return Http::response('ok', 200);
        });

        $owner = $this->makeUser();
        $workflow = $this->makeWorkflow($owner, [
            'nodes' => [
                ['id' => 'n1', 'type' => 'http', 'app' => 'http', 'label' => 'Call hook', 'config' => ['method' => 'GET', 'url' => 'https://example.com/hook']],
            ],
        ]);

        $run = app(WorkflowEngine::class)->run($workflow, [], 'manual');

        $this->assertSame('success', $run->status);
        $this->assertSame(2, $run->steps()->first()->attempts);
        $this->assertSame(2, $calls);
    }
}
