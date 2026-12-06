<?php

namespace App\Console\Commands;

use App\Models\Trigger;
use App\Services\CronParser;
use App\Services\WorkflowEngine;
use DateTimeImmutable;
use Illuminate\Console\Command;

class RunDueWorkflows extends Command
{
    protected $signature = 'automation:run-due';

    protected $description = 'Run active scheduled workflows whose cron schedule is due';

    public function handle(CronParser $cron, WorkflowEngine $engine): int
    {
        $now = new DateTimeImmutable('now', new \DateTimeZone('Asia/Riyadh'));
        $ran = 0;

        $triggers = Trigger::with('workflow')
            ->where('type', 'schedule')
            ->whereHas('workflow', fn ($q) => $q->where('status', 'active'))
            ->get();

        foreach ($triggers as $trigger) {
            $config = $trigger->config ?? [];
            $expression = $config['cron'] ?? null;

            if (! $expression) {
                continue;
            }

            $timezone = $config['timezone'] ?? 'Asia/Riyadh';

            try {
                $lastRunAt = $config['last_run_at'] ?? null;
                $from = $lastRunAt
                    ? new DateTimeImmutable($lastRunAt, new \DateTimeZone($timezone))
                    : $now->modify('-2 minutes');

                $nextRun = $cron->nextRun($expression, $timezone, $from);
            } catch (\Throwable $e) {
                $this->warn("Skipping workflow #{$trigger->workflow_id}: invalid cron '{$expression}' ({$e->getMessage()})");
                continue;
            }

            if ($nextRun <= $now) {
                $run = $engine->run($trigger->workflow, ['scheduled_at' => $now->format(DATE_ATOM)], 'schedule');
                $ran++;

                $config['last_run_at'] = $now->format(DATE_ATOM);
                $trigger->config = $config;
                $trigger->save();

                $this->info("Ran workflow #{$trigger->workflow_id} (run #{$run->id}, {$run->status}).");
            }
        }

        $this->info("Done. {$ran} scheduled workflow(s) ran.");

        return self::SUCCESS;
    }
}
