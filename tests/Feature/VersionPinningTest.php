<?php

namespace Tests\Feature;

use App\Services\WorkflowEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VersionPinningTest extends TestCase
{
    use MakesWorkflows, RefreshDatabase;

    public function test_run_records_workflow_version_at_run_time(): void
    {
        $owner = $this->makeUser();
        $workflow = $this->makeWorkflow($owner, [
            'nodes' => [
                ['id' => 'n1', 'type' => 'transform', 'app' => 'core', 'label' => 'V1', 'config' => ['mapping' => ['v' => 'one']]],
            ],
        ], version: 1);

        $engine = app(WorkflowEngine::class);
        $runV1 = $engine->run($workflow, [], 'manual');

        $this->assertSame(1, $runV1->version);

        // Edit the workflow: new definition, bumped version.
        $workflow->update([
            'version' => 2,
            'definition' => [
                'nodes' => [
                    ['id' => 'n1', 'type' => 'transform', 'app' => 'core', 'label' => 'V2', 'config' => ['mapping' => ['v' => 'two']]],
                ],
            ],
        ]);

        $runV2 = $engine->run($workflow->fresh(), [], 'manual');

        $this->assertSame(2, $runV2->version);
        $this->assertSame('two', $runV2->steps()->first()->output['v']);

        // The old run still records version 1 and its v1 output.
        $this->assertSame(1, $runV1->fresh()->version);
        $this->assertSame('one', $runV1->fresh()->steps()->first()->output['v']);
    }
}
