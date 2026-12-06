<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\User;
use App\Models\Workflow;
use App\Services\WorkflowEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTokenTest extends TestCase
{
    use RefreshDatabase;

    private function makeToken(User $user, string $plain = 'baraa_test_plain_token_123'): ApiToken
    {
        return ApiToken::create([
            'user_id' => $user->id,
            'name' => 'مفتاح اختبار',
            'token' => hash('sha256', $plain),
        ]);
    }

    public function test_create_token_shows_plain_value_once_and_stores_hash(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post('/settings/tokens', ['name' => 'تكامل المتجر']);

        $response->assertRedirect(route('tokens.index'));
        $response->assertSessionHas('plain_token');
        $plain = session('plain_token');

        $this->assertNotEmpty($plain);
        $this->assertDatabaseHas('api_tokens', [
            'name' => 'تكامل المتجر',
            'token' => hash('sha256', $plain),
        ]);
        // The plain value itself must never be stored.
        $this->assertDatabaseMissing('api_tokens', ['token' => $plain]);

        // Plain token is shown on the result page (flashed once)...
        $followUp = $this->actingAs($admin)->get('/settings/tokens');
        $followUp->assertOk();
        $followUp->assertSee($plain);

        // ...and gone on the next visit.
        $again = $this->actingAs($admin)->get('/settings/tokens');
        $again->assertDontSee($plain);
    }

    public function test_viewer_cannot_access_tokens(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);

        $this->actingAs($viewer)->get('/settings/tokens')->assertForbidden();
    }

    public function test_api_trigger_rejects_bad_token_with_401(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $workflow = Workflow::create([
            'user_id' => $admin->id,
            'name' => 'نشط',
            'slug' => 'active-workflow',
            'status' => 'active',
            'definition' => ['nodes' => []],
        ]);

        $response = $this->postJson("/api/workflows/{$workflow->id}/run", ['foo' => 'bar'], [
            'Authorization' => 'Bearer wrong-token',
        ]);

        $response->assertUnauthorized();
    }

    public function test_api_trigger_rejects_missing_token_with_401(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $workflow = Workflow::create([
            'user_id' => $admin->id,
            'name' => 'نشط',
            'slug' => 'active-workflow-2',
            'status' => 'active',
            'definition' => ['nodes' => []],
        ]);

        $this->postJson("/api/workflows/{$workflow->id}/run", [])->assertUnauthorized();
    }

    public function test_api_trigger_returns_404_for_inactive_workflow(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->makeToken($admin);
        $workflow = Workflow::create([
            'user_id' => $admin->id,
            'name' => 'متوقف',
            'slug' => 'paused-workflow',
            'status' => 'paused',
            'definition' => ['nodes' => []],
        ]);

        $response = $this->postJson("/api/workflows/{$workflow->id}/run", [], [
            'Authorization' => 'Bearer baraa_test_plain_token_123',
        ]);

        $response->assertNotFound();
    }

    public function test_api_trigger_returns_202_on_active_workflow(): void
    {
        if (! class_exists(WorkflowEngine::class)) {
            $this->markTestSkipped('WorkflowEngine not built yet (engine worker owns it) — 401/404 paths covered above.');
        }

        $admin = User::factory()->create(['role' => 'admin']);
        $this->makeToken($admin);
        $workflow = Workflow::create([
            'user_id' => $admin->id,
            'name' => 'نشط بدون عقد',
            'slug' => 'active-empty-workflow',
            'status' => 'active',
            'definition' => ['nodes' => []],
        ]);

        $response = $this->postJson("/api/workflows/{$workflow->id}/run", ['order_number' => 'ORD-1001'], [
            'Authorization' => 'Bearer baraa_test_plain_token_123',
        ]);

        $response->assertStatus(202);
        $response->assertJsonStructure(['run_id', 'status']);
        $this->assertDatabaseHas('runs', ['id' => $response->json('run_id')]);
    }

    public function test_admin_can_revoke_any_token_and_editor_only_own(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $editor = User::factory()->create(['role' => 'editor']);
        $adminToken = $this->makeToken($admin);
        $editorToken = ApiToken::create([
            'user_id' => $editor->id,
            'name' => 'مفتاح المحرر',
            'token' => hash('sha256', 'editor-plain'),
        ]);

        // Editor cannot revoke admin's token.
        $this->actingAs($editor)->delete("/settings/tokens/{$adminToken->id}")->assertForbidden();

        // Editor can revoke own token.
        $this->actingAs($editor)->delete("/settings/tokens/{$editorToken->id}")
            ->assertRedirect(route('tokens.index'));
        $this->assertDatabaseMissing('api_tokens', ['id' => $editorToken->id]);

        // Admin can revoke any token.
        $other = $this->makeToken($editor, 'baraa_test_plain_token_456');
        $this->actingAs($admin)->delete("/settings/tokens/{$other->id}")
            ->assertRedirect(route('tokens.index'));
        $this->assertDatabaseMissing('api_tokens', ['id' => $other->id]);
    }
}
