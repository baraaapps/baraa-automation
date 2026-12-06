<?php

namespace App\Http\Controllers;

use App\Models\Trigger;
use App\Services\WorkflowEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    /** POST /webhooks/{key} — no auth; the key itself is the credential. */
    public function handle(Request $request, string $key, WorkflowEngine $engine): JsonResponse
    {
        $trigger = Trigger::with('workflow')->where('webhook_key', $key)->first();

        if (! $trigger || ! $trigger->workflow) {
            return response()->json(['error' => 'webhook key غير صحيح'], 401);
        }

        if ($trigger->workflow->status !== 'active') {
            return response()->json(['error' => 'سير العمل غير نشط'], 404);
        }

        $payload = $request->json()->all();
        $payload = is_array($payload) ? $payload : [];
        // Also accept form-encoded bodies.
        if (empty($payload) && $request->all()) {
            $payload = $request->all();
        }

        $run = $engine->run($trigger->workflow, $payload, 'webhook');

        $response = ['run_id' => $run->id, 'status' => $run->status];

        if ($run->webhookResponse !== null) {
            $response['response'] = $run->webhookResponse;
        }

        return response()->json($response, 202);
    }
}
