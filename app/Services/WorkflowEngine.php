<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Run;
use App\Models\RunStep;
use App\Models\Setting;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Executes a workflow definition node by node, logging every step.
 *
 * Run statuses: success | partial | failed (see runs.status enum).
 * Delay nodes sleep at most 5 seconds (safety cap for sync/demo runs).
 * HTTP/email nodes retry up to automation.max_attempts (default 3)
 * with automation.retry_backoff_seconds (default 1) between attempts.
 */
class WorkflowEngine
{
    public const MAX_DELAY_SECONDS = 5;

    /** Set by a webhook_response node; read by WebhookController. Not persisted on Run. */
    public ?string $webhookResponse = null;

    public function __construct(
        protected TemplateEngine $templates = new TemplateEngine,
        protected ConditionEvaluator $conditions = new ConditionEvaluator,
    ) {
    }

    public function run(Workflow $workflow, array $payload, string $triggerType): Run
    {
        $this->webhookResponse = null;
        $startedAt = now();

        $run = Run::create([
            'workflow_id' => $workflow->id,
            'version' => $workflow->version,
            'trigger_type' => $triggerType,
            'status' => 'running',
            'started_at' => $startedAt,
            'payload' => $payload,
        ]);

        $definition = $workflow->definition ?? [];
        $nodes = $definition['nodes'] ?? [];
        $context = $payload;
        $failed = false;
        $partial = false;

        try {
            foreach ($nodes as $node) {
                $result = $this->executeNode($run, $node, $context);

                if ($result === 'failed') {
                    $failed = true;
                    break;
                }

                if ($result === 'partial') {
                    $partial = true;
                }
            }
        } catch (Throwable $e) {
            $failed = true;
            $run->error = $e->getMessage();
        }

        $finishedAt = now();

        $run->update([
            'status' => $failed ? 'failed' : ($partial ? 'partial' : 'success'),
            'finished_at' => $finishedAt,
            'duration_ms' => $startedAt->diffInMilliseconds($finishedAt),
            'error' => $run->error,
        ]);

        $run->webhookResponse = $this->webhookResponse;

        return $run;
    }

    /**
     * Execute one node (recursively for condition/loop branches).
     * Returns 'success' | 'partial' | 'failed'.
     */
    protected function executeNode(Run $run, array $node, array &$context, ?int $parentStepId = null): string
    {
        $type = $node['type'] ?? 'unknown';
        $config = $node['config'] ?? [];
        $nodeId = $node['id'] ?? uniqid('n');
        $label = $node['label'] ?? $type;

        return match ($type) {
            'http' => $this->executeHttp($run, $nodeId, $label, $node, $config, $context, $parentStepId),
            'email' => $this->executeEmail($run, $nodeId, $label, $node, $config, $context, $parentStepId),
            'transform' => $this->executeTransform($run, $nodeId, $label, $node, $config, $context, $parentStepId),
            'condition' => $this->executeCondition($run, $nodeId, $label, $node, $config, $context, $parentStepId),
            'delay' => $this->executeDelay($run, $nodeId, $label, $node, $config, $parentStepId),
            'loop' => $this->executeLoop($run, $nodeId, $label, $node, $config, $context, $parentStepId),
            'notify' => $this->executeNotify($run, $nodeId, $label, $node, $config, $context, $parentStepId),
            'webhook_response' => $this->executeWebhookResponse($run, $nodeId, $label, $node, $config, $context, $parentStepId),
            default => (function () use ($run, $nodeId, $node, $config, $parentStepId, $type): string {
                $this->logStep($run, $nodeId, $node, $config, $parentStepId, 'failed', null, 'unknown node type: '.$type, 0, 0);

                return 'failed';
            })(),
        };
    }

    // ------------------------------------------------------------------
    // Node handlers
    // ------------------------------------------------------------------

    protected function executeHttp(Run $run, string $nodeId, string $label, array $node, array $config, array $context, ?int $parentStepId): string
    {
        $method = strtoupper($this->templates->render($config['method'] ?? 'GET', $context));
        $url = $this->templates->render($config['url'] ?? '', $context);
        $headers = $this->templates->renderArray($config['headers'] ?? [], $context);
        $body = $this->templates->render($config['body'] ?? '', $context);
        $timeout = (int) (Setting::get('automation.step_timeout', '30') ?? 30);

        $input = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body];
        $started = microtime(true);
        $attempts = 0;
        $lastError = null;
        $output = null;

        while ($attempts < $this->maxAttempts()) {
            $attempts++;

            try {
                $response = Http::timeout($timeout)
                    ->withHeaders($headers)
                    ->send($method, $url, ['body' => $body]);

                $output = [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ];

                if ($response->status() >= 400) {
                    throw new \RuntimeException('HTTP '.$response->status().' from '.$url);
                }

                $this->logStep($run, $nodeId, $node, $input, $parentStepId, 'success', $output, null, $attempts, $this->elapsedMs($started));

                return 'success';
            } catch (Throwable $e) {
                $lastError = $e->getMessage();
                $output = $output ?? ['error' => $lastError];

                if ($attempts < $this->maxAttempts()) {
                    $this->sleepBackoff($attempts);
                }
            }
        }

        $this->logStep($run, $nodeId, $node, $input, $parentStepId, 'failed', $output, $lastError, $attempts, $this->elapsedMs($started));

        return 'failed';
    }

    protected function executeEmail(Run $run, string $nodeId, string $label, array $node, array $config, array $context, ?int $parentStepId): string
    {
        $to = $this->templates->render($config['to'] ?? '', $context);
        $subject = $this->templates->render($config['subject'] ?? '', $context);
        $body = $this->templates->render($config['body'] ?? '', $context);

        $input = ['to' => $to, 'subject' => $subject, 'body' => $body];
        $started = microtime(true);
        $attempts = 0;
        $lastError = null;

        while ($attempts < $this->maxAttempts()) {
            $attempts++;

            try {
                Mail::raw($body, function ($message) use ($to, $subject) {
                    $message->to($to)->subject($subject);
                });

                $output = ['sent_to' => $to, 'driver' => config('mail.default')];
                $this->logStep($run, $nodeId, $node, $input, $parentStepId, 'success', $output, null, $attempts, $this->elapsedMs($started));

                return 'success';
            } catch (Throwable $e) {
                $lastError = $e->getMessage();

                if ($attempts < $this->maxAttempts()) {
                    $this->sleepBackoff($attempts);
                }
            }
        }

        $this->logStep($run, $nodeId, $node, $input, $parentStepId, 'failed', null, $lastError, $attempts, $this->elapsedMs($started));

        return 'failed';
    }

    protected function executeTransform(Run $run, string $nodeId, string $label, array $node, array $config, array &$context, ?int $parentStepId): string
    {
        $started = microtime(true);
        $mapping = $config['mapping'] ?? [];
        $mapped = [];

        foreach ($mapping as $target => $template) {
            $mapped[$target] = $this->templates->render((string) $template, $context);
        }

        // Merge into context under the node id AND top-level.
        $context[$nodeId] = $mapped;
        $context = array_merge($context, $mapped);

        $this->logStep($run, $nodeId, $node, ['mapping' => $mapping], $parentStepId, 'success', $mapped, null, 1, $this->elapsedMs($started));

        return 'success';
    }

    protected function executeCondition(Run $run, string $nodeId, string $label, array $node, array $config, array $context, ?int $parentStepId): string
    {
        $started = microtime(true);
        $result = $this->conditions->evaluate($config, $context);
        $branch = $result ? 'true' : 'false';
        $branchNodes = $result ? ($node['true_nodes'] ?? []) : ($node['false_nodes'] ?? []);

        $this->logStep($run, $nodeId, $node, $config, $parentStepId, 'success', ['result' => $result, 'branch' => $branch], null, 1, $this->elapsedMs($started));

        // Condition step itself never fails the run; branch failures do.
        $branchFailed = false;
        $branchPartial = false;

        foreach ($branchNodes as $child) {
            $childResult = $this->executeNode($run, $child, $context, $parentStepId);

            if ($childResult === 'failed') {
                $branchFailed = true;
                break;
            }

            if ($childResult === 'partial') {
                $branchPartial = true;
            }
        }

        return $branchFailed ? 'failed' : ($branchPartial ? 'partial' : 'success');
    }

    protected function executeDelay(Run $run, string $nodeId, string $label, array $node, array $config, ?int $parentStepId): string
    {
        $started = microtime(true);
        $requested = (int) ($config['seconds'] ?? 0);
        $seconds = min(max($requested, 0), self::MAX_DELAY_SECONDS);

        if ($seconds > 0) {
            sleep($seconds);
        }

        $output = ['delayed_seconds' => $seconds];
        if ($requested > self::MAX_DELAY_SECONDS) {
            $output['requested_seconds'] = $requested;
            $output['note'] = 'capped at '.self::MAX_DELAY_SECONDS.' seconds for safety';
        }

        $this->logStep($run, $nodeId, $node, $config, $parentStepId, 'success', $output, null, 1, $this->elapsedMs($started));

        return 'success';
    }

    protected function executeLoop(Run $run, string $nodeId, string $label, array $node, array $config, array $context, ?int $parentStepId): string
    {
        $started = microtime(true);
        $itemsPath = trim((string) ($config['items'] ?? ''));
        $items = $this->resolveItems($itemsPath, $context);
        $subNodes = $node['sub_nodes'] ?? [];

        $parentStep = $this->logStep($run, $nodeId, $node, $config, $parentStepId, 'running', null, null, 1, 0);

        $processed = 0;
        $failed = 0;

        foreach ($items as $index => $item) {
            $itemContext = array_merge($context, ['item' => $item, 'index' => $index]);
            $itemFailed = false;

            foreach ($subNodes as $child) {
                $childResult = $this->executeNode($run, $child, $itemContext, $parentStep->id);

                if ($childResult === 'failed') {
                    $itemFailed = true;
                    break;
                }
            }

            $itemFailed ? $failed++ : $processed++;
        }

        $output = ['processed' => $processed, 'failed' => $failed, 'total' => count($items)];

        $parentStep->update([
            'status' => 'success',
            'output' => $output,
            'duration_ms' => $this->elapsedMs($started),
        ]);

        return $failed > 0 ? 'partial' : 'success';
    }

    protected function executeNotify(Run $run, string $nodeId, string $label, array $node, array $config, array $context, ?int $parentStepId): string
    {
        $started = microtime(true);
        $message = $this->templates->render($config['message'] ?? '', $context);
        $workflow = $run->workflow;

        $recipients = User::where('id', $workflow->user_id)
            ->orWhere('role', 'admin')
            ->get()
            ->unique('id');

        $notified = null;

        foreach ($recipients as $user) {
            Notification::create([
                'user_id' => $user->id,
                'type' => 'workflow',
                'title' => 'إشعار من سير العمل: '.$workflow->name,
                'body' => $message,
                'data' => ['workflow_id' => $workflow->id, 'run_id' => $run->id, 'node_id' => $nodeId],
            ]);

            $notified ??= $user->id;
        }

        $this->logStep($run, $nodeId, $node, $config, $parentStepId, 'success', ['notified' => $notified, 'recipients' => $recipients->count()], null, 1, $this->elapsedMs($started));

        return 'success';
    }

    protected function executeWebhookResponse(Run $run, string $nodeId, string $label, array $node, array $config, array $context, ?int $parentStepId): string
    {
        $started = microtime(true);
        $body = $this->templates->render($config['body'] ?? '', $context);

        $this->webhookResponse = $body;

        $this->logStep($run, $nodeId, $node, $config, $parentStepId, 'success', ['body' => $body], null, 1, $this->elapsedMs($started));

        return 'success';
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    protected function resolveItems(string $itemsPath, array $context): array
    {
        if ($itemsPath === '') {
            return [];
        }

        // "{{orders}}" → resolve "orders"; plain "orders" also allowed.
        if (preg_match('/^\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}$/', $itemsPath, $m)) {
            $itemsPath = $m[1];
        }

        $resolved = $this->templates->resolve($itemsPath, $context);

        return is_array($resolved) ? array_values($resolved) : [];
    }

    protected function maxAttempts(): int
    {
        return max(1, (int) (Setting::get('automation.max_attempts', '3') ?? 3));
    }

    protected function retryBackoffSeconds(): int
    {
        return max(0, (int) (Setting::get('automation.retry_backoff_seconds', '1') ?? 1));
    }

    protected function sleepBackoff(int $attempt): void
    {
        $seconds = $this->retryBackoffSeconds() * $attempt;

        if ($seconds > 0) {
            sleep($seconds);
        }
    }

    protected function elapsedMs(float $started): int
    {
        return (int) round((microtime(true) - $started) * 1000);
    }

    /**
     * Create a RunStep and return it.
     */
    protected function logStep(
        Run $run,
        string $nodeId,
        array $node,
        mixed $input,
        ?int $parentStepId,
        string $status,
        mixed $output,
        ?string $error,
        int $attempts,
        int $durationMs,
    ): RunStep {
        $step = RunStep::create([
            'run_id' => $run->id,
            'node_id' => $nodeId,
            'app' => $node['app'] ?? $node['type'] ?? 'unknown',
            'action' => $node['type'] ?? 'unknown',
            'status' => $status,
            'input' => is_array($input) ? $input : ['value' => $input],
            'output' => is_array($output) ? $output : ($output === null ? null : ['value' => $output]),
            'error' => $error,
            'attempts' => $attempts,
            'duration_ms' => $durationMs,
            'parent_step_id' => $parentStepId,
        ]);

        return $step;
    }
}
