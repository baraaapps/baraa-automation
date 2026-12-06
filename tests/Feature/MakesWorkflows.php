<?php

namespace Tests\Feature;

use App\Models\Trigger;
use App\Models\User;
use App\Models\Workflow;

trait MakesWorkflows
{
    protected function makeUser(string $role = 'admin'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    protected function makeWorkflow(User $owner, array $definition, string $status = 'active', int $version = 1): Workflow
    {
        return Workflow::create([
            'user_id' => $owner->id,
            'name' => 'Test Workflow '.uniqid(),
            'slug' => 'test-workflow-'.uniqid(),
            'status' => $status,
            'definition' => $definition,
            'version' => $version,
        ]);
    }

    protected function makeWebhookTrigger(Workflow $workflow, string $key = 'test-key-123'): Trigger
    {
        return Trigger::create([
            'workflow_id' => $workflow->id,
            'type' => 'webhook',
            'config' => [],
            'webhook_key' => $key,
        ]);
    }
}
