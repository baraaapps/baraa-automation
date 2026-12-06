<?php

namespace Tests\Feature;

use App\Services\WorkflowEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoopTest extends TestCase
{
    use MakesWorkflows, RefreshDatabase;

    public function test_loop_over_three_items_logs_parent_and_child_steps(): void
    {
        $owner = $this->makeUser();
        $workflow = $this->makeWorkflow($owner, [
            'nodes' => [
                [
                    'id' => 'loop1', 'type' => 'loop', 'app' => 'core', 'label' => 'For each order',
                    'config' => ['items' => '{{orders}}'],
                    'sub_nodes' => [
                        ['id' => 't1', 'type' => 'transform', 'app' => 'core', 'label' => 'Map item', 'config' => ['mapping' => ['item_total' => '{{item.total}}']]],
                    ],
                ],
            ],
        ]);

        $payload = ['orders' => [
            ['id' => 1, 'total' => 100],
            ['id' => 2, 'total' => 200],
            ['id' => 3, 'total' => 300],
        ]];

        $run = app(WorkflowEngine::class)->run($workflow, $payload, 'manual');

        $this->assertSame('success', $run->status);

        $steps = $run->steps()->orderBy('id')->get();
        $this->assertCount(4, $steps, '1 parent step + 3 child steps');

        $parent = $steps->firstWhere('node_id', 'loop1');
        $this->assertNull($parent->parent_step_id);
        $this->assertSame(['processed' => 3, 'failed' => 0, 'total' => 3], $parent->output);

        $children = $steps->where('parent_step_id', $parent->id);
        $this->assertCount(3, $children);
        $this->assertTrue($children->every(fn ($s) => $s->status === 'success'));
        $this->assertSame(['100', '200', '300'], $children->pluck('output.item_total')->values()->all());
    }

    public function test_loop_with_failing_item_marks_run_partial_and_continues(): void
    {
        $owner = $this->makeUser();
        $workflow = $this->makeWorkflow($owner, [
            'nodes' => [
                [
                    'id' => 'loop1', 'type' => 'loop', 'app' => 'core', 'label' => 'For each',
                    'config' => ['items' => '{{orders}}'],
                    'sub_nodes' => [
                        ['id' => 'bad', 'type' => 'unknown_type', 'app' => 'core', 'label' => 'Bad node', 'config' => []],
                    ],
                ],
            ],
        ]);

        $run = app(WorkflowEngine::class)->run($workflow, ['orders' => [['id' => 1], ['id' => 2]]], 'manual');

        $this->assertSame('partial', $run->status);

        $parent = $run->steps()->whereNull('parent_step_id')->first();
        $this->assertSame(['processed' => 0, 'failed' => 2, 'total' => 2], $parent->output);
    }
}
