<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleGateTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    /** Does a route exist for this method + URI? (Worker 1 owns /workflows routes.) */
    private function routeExists(string $method, string $uri): bool
    {
        foreach (Route::getRoutes() as $route) {
            if (in_array(strtoupper($method), $route->methods(), true) && $route->uri() === $uri) {
                return true;
            }
        }

        return false;
    }

    public function test_viewer_cannot_create_workflow(): void
    {
        if (! $this->routeExists('POST', 'workflows')) {
            $this->markTestSkipped('POST /workflows route not registered yet (Worker 1 owns workflows routes).');
        }

        $response = $this->actingAs($this->user('viewer'))->post('/workflows', [
            'name' => 'اختبار',
            'slug' => 'test-workflow',
        ]);

        $response->assertForbidden();
    }

    public function test_editor_cannot_delete_admins_workflow(): void
    {
        if (! $this->routeExists('DELETE', 'workflows/{workflow}')) {
            $this->markTestSkipped('DELETE /workflows/{workflow} route not registered yet (Worker 1 owns workflows routes).');
        }

        $admin = $this->user('admin');
        $workflow = Workflow::create([
            'user_id' => $admin->id,
            'name' => 'سير عمل المدير',
            'slug' => 'admin-workflow',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($this->user('editor'))->delete("/workflows/{$workflow->id}");

        $response->assertForbidden();
    }

    public function test_viewer_cannot_access_teams(): void
    {
        $response = $this->actingAs($this->user('viewer'))->get('/teams');

        $response->assertForbidden();
    }

    public function test_editor_cannot_access_teams(): void
    {
        $response = $this->actingAs($this->user('editor'))->get('/teams');

        $response->assertForbidden();
    }

    public function test_admin_can_access_teams(): void
    {
        $response = $this->actingAs($this->user('admin'))->get('/teams');

        $response->assertOk();
    }

    public function test_guest_is_redirected_from_dashboard_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }
}
