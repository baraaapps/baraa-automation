<?php

namespace Tests\Feature;

use App\Models\Run;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_sees_dashboard_with_kpi_labels(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('سير العمل');
        $response->assertSee('تشغيلات اليوم');
        $response->assertSee('نسبة النجاح');
        $response->assertSee('متوسط المدة');
    }

    public function test_dashboard_handles_empty_database_gracefully(): void
    {
        // RefreshDatabase with only a user: no workflows, no runs at all.
        $user = User::factory()->create(['role' => 'viewer']);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('سير العمل');
        $response->assertSee('لا توجد تشغيلات');
        $response->assertSee('لا توجد سير عمل بعد');
        // Success rate 0 with no division-by-zero error, avg duration 0 ms.
        $response->assertSee('0٪');
        $response->assertSee('0 م.ث');
    }

    public function test_dashboard_shows_recent_runs_and_top_workflows(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $workflow = Workflow::create([
            'user_id' => $user->id,
            'name' => 'إشعار طلب جديد',
            'slug' => 'new-order-notify',
            'status' => 'active',
        ]);

        Run::create([
            'workflow_id' => $workflow->id,
            'version' => 1,
            'trigger_type' => 'manual',
            'status' => 'success',
            'started_at' => now(),
            'finished_at' => now()->addMilliseconds(1500),
            'duration_ms' => 1500,
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('إشعار طلب جديد');
        $response->assertSee('1.5 ث');
        $response->assertSee('100٪');
        $response->assertSee('أحدث التشغيلات');
        $response->assertSee('أكثر سير العمل تشغيلاً');
    }
}
