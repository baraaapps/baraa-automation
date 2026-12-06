<?php

namespace Database\Seeders;

use App\Models\DemoCustomer;
use App\Models\DemoOrder;
use App\Models\Run;
use App\Models\RunStep;
use App\Models\Workflow;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    /** Runs per workflow slug. */
    private const PLAN = [
        'new-order-notify' => ['count' => 120, 'success_rate' => 90],
        'daily-sales-report' => ['count' => 120, 'success_rate' => 90],
        'failing-forwarder' => ['count' => 60, 'success_rate' => 20],
    ];

    /** Step blueprints per workflow slug: [app, action, node_id]. */
    private const STEPS = [
        'new-order-notify' => [
            ['demo-store', 'order.created', 'n1'],
            ['transform', 'map-order', 'n2'],
            ['email', 'send', 'n3'],
        ],
        'daily-sales-report' => [
            ['schedule', 'daily', 'n1'],
            ['transform', 'aggregate', 'n2'],
            ['email', 'send', 'n3'],
        ],
        'failing-forwarder' => [
            ['webhook', 'receive', 'n1'],
            ['transform', 'map-order', 'n2'],
            ['http', 'forward', 'n3'],
            ['email', 'send', 'n4'],
        ],
    ];

    private const FAILED_ERRORS = [
        'HTTP 502 Bad Gateway من الطرف الخارجي',
        'انتهت مهلة الاتصال (timeout) بعد 30 ثانية',
        'HTTP 500 Internal Server Error من نظام الطرف الثالث',
        'تعذّر الاتصال بالمضيف الخارجي: Connection refused',
    ];

    private const CUSTOMERS = [
        ['محمد العتيبي', 'mohammed@example.com', '+966555111001', 'الرياض'],
        ['سارة القحطاني', 'sara@example.com', '+966555111002', 'جدة'],
        ['عبدالله الشمري', 'abdullah@example.com', '+966555111003', 'الدمام'],
        ['نورة الدوسري', 'noura@example.com', '+966555111004', 'مكة المكرمة'],
        ['خالد الغامدي', 'khaled@example.com', '+966555111005', 'المدينة المنورة'],
        ['ريم الحربي', 'reem@example.com', '+966555111006', 'الرياض'],
        ['فهد المطيري', 'fahad@example.com', '+966555111007', 'بريدة'],
        ['لمى السبيعي', 'lama@example.com', '+966555111008', 'أبها'],
        ['يوسف الزهراني', 'yousef@example.com', '+966555111009', 'تبوك'],
        ['هند العمري', 'hind@example.com', '+966555111010', 'الخبر'],
    ];

    private const ORDER_STATUSES = ['completed', 'completed', 'completed', 'paid', 'shipped', 'pending', 'cancelled'];

    public function run(): void
    {
        // Clean re-seed (children first).
        DB::table('run_steps')->delete();
        DB::table('runs')->delete();
        DB::table('demo_orders')->delete();
        DB::table('demo_customers')->delete();

        $now = now();
        // Every seeded timestamp must be <= now minus 5 minutes, and within the past 30 days.
        $latest = $now->copy()->subMinutes(5);

        foreach (self::CUSTOMERS as $i => [$name, $email, $phone, $city]) {
            DemoCustomer::create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'payload' => ['city' => $city],
                'created_at' => $latest->copy()->subDays(rand(0, 29))->subHours(rand(0, 23)),
                'updated_at' => $now,
            ]);
        }

        $customerNames = array_column(self::CUSTOMERS, 0);
        for ($i = 1; $i <= 15; $i++) {
            DemoOrder::create([
                'order_number' => 'ORD-'.(1000 + $i),
                'customer_name' => $customerNames[array_rand($customerNames)],
                'total' => rand(50, 2500) + (rand(0, 99) / 100),
                'status' => self::ORDER_STATUSES[array_rand(self::ORDER_STATUSES)],
                'payload' => [
                    'items' => rand(1, 6),
                    'city' => self::CUSTOMERS[array_rand(self::CUSTOMERS)][3],
                    'currency' => 'SAR',
                ],
                'created_at' => $latest->copy()->subDays(rand(0, 29))->subHours(rand(0, 23)),
                'updated_at' => $now,
            ]);
        }

        // Runs — only for workflows that exist (Worker 2's WorkflowSeeder).
        foreach (self::PLAN as $slug => $plan) {
            $workflow = Workflow::where('slug', $slug)->first();
            if ($workflow === null) {
                continue;
            }

            for ($i = 0; $i < $plan['count']; $i++) {
                $this->seedRun($workflow, $slug, $plan['success_rate'], $latest);
            }
        }
    }

    private function seedRun(Workflow $workflow, string $slug, int $successRate, $latest): void
    {
        $isSuccess = rand(1, 100) <= $successRate;
        $durationMs = rand(200, 8000);

        // started_at inside [now-30d, now-5m]; finished_at clamped to <= now-5m.
        $startedAt = $latest->copy()->subSeconds(rand(0, 30 * 24 * 3600 - 300));
        $finishedAt = $startedAt->copy()->addMilliseconds($durationMs);
        if ($finishedAt->greaterThan($latest)) {
            $finishedAt = $latest->copy();
        }

        $run = Run::create([
            'workflow_id' => $workflow->id,
            'version' => $workflow->version ?? 1,
            'trigger_type' => $slug === 'daily-sales-report' ? 'schedule' : ($slug === 'failing-forwarder' ? 'webhook' : 'demo-store'),
            'status' => $isSuccess ? 'success' : 'failed',
            'started_at' => $startedAt,
            'finished_at' => $finishedAt,
            'duration_ms' => $durationMs,
            'payload' => ['order_number' => 'ORD-'.rand(1001, 1015)],
            'error' => $isSuccess ? null : self::FAILED_ERRORS[array_rand(self::FAILED_ERRORS)],
            'created_at' => $startedAt,
            'updated_at' => $startedAt,
        ]);

        $blueprint = self::STEPS[$slug];
        // 2–5 steps: use the blueprint, then pad with extra transform/email nodes if needed.
        $stepCount = rand(2, 5);
        $steps = $blueprint;
        $extra = [
            ['transform', 'filter', 'n4'],
            ['email', 'send', 'n5'],
        ];
        while (count($steps) < $stepCount) {
            $steps[] = $extra[(count($steps) - count($blueprint)) % count($extra)];
        }
        $steps = array_slice($steps, 0, $stepCount);

        $remaining = $durationMs;
        foreach ($steps as $index => [$app, $action, $nodeId]) {
            $isLast = $index === count($steps) - 1;
            $stepDuration = $isLast ? max(50, $remaining) : (int) ($remaining * rand(20, 50) / 100);
            $remaining -= $stepDuration;

            // In a failed run, the failing step is the last executed one.
            $stepFailed = ! $isSuccess && $isLast;
            $attempts = $stepFailed ? rand(2, 3) : 1;

            RunStep::create([
                'run_id' => $run->id,
                'node_id' => $nodeId,
                'app' => $app,
                'action' => $action,
                'status' => $stepFailed ? 'failed' : 'success',
                'input' => ['order_number' => 'ORD-'.rand(1001, 1015), 'node' => $nodeId],
                'output' => $stepFailed ? null : ['ok' => true, 'node' => $nodeId],
                'error' => $stepFailed ? $run->error : null,
                'attempts' => $attempts,
                'duration_ms' => $stepDuration,
            ]);
        }
    }
}
