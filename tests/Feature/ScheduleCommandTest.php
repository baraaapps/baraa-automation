<?php

namespace Tests\Feature;

use App\Models\Trigger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleCommandTest extends TestCase
{
    use MakesWorkflows, RefreshDatabase;

    public function test_run_due_executes_due_schedule_and_updates_last_run(): void
    {
        $owner = $this->makeUser();
        $workflow = $this->makeWorkflow($owner, [
            'nodes' => [
                ['id' => 'n1', 'type' => 'transform', 'app' => 'core', 'label' => 'T', 'config' => ['mapping' => ['x' => '1']]],
            ],
        ]);

        Trigger::create([
            'workflow_id' => $workflow->id,
            'type' => 'schedule',
            'config' => ['cron' => '* * * * *', 'timezone' => 'Asia/Riyadh'],
        ]);

        $this->artisan('automation:run-due')
            ->expectsOutputToContain('1 scheduled workflow(s) ran.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('runs', ['workflow_id' => $workflow->id, 'trigger_type' => 'schedule', 'status' => 'success']);
        $this->assertNotNull(Trigger::first()->config['last_run_at']);
    }

    public function test_run_due_skips_not_yet_due_schedule(): void
    {
        $owner = $this->makeUser();
        $workflow = $this->makeWorkflow($owner, ['nodes' => []]);

        // Due only at 23:59; last run was 1 minute ago, so next run is tomorrow.
        Trigger::create([
            'workflow_id' => $workflow->id,
            'type' => 'schedule',
            'config' => [
                'cron' => '59 23 * * *',
                'timezone' => 'Asia/Riyadh',
                'last_run_at' => now()->subMinute()->toAtomString(),
            ],
        ]);

        $this->artisan('automation:run-due')->assertExitCode(0);
        $this->assertDatabaseCount('runs', 0);
    }
}
