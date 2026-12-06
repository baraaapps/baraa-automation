<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Models\Workflow;
use App\Services\WorkflowEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApiTokenController extends Controller
{
    /** GET /settings/tokens — admin sees all tokens, others see only their own. */
    public function index(Request $request): View
    {
        $query = ApiToken::with('user')->latest();

        if (! $request->user()->isAdmin()) {
            $query->where('user_id', $request->user()->id);
        }

        return view('settings.tokens.index', [
            'tokens' => $query->get(),
            'plainToken' => $request->session()->get('plain_token'),
        ]);
    }

    /** POST /settings/tokens — create a token; plain value is flashed ONCE. */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $plain = 'baraa_'.bin2hex(random_bytes(24));

        ApiToken::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'token' => hash('sha256', $plain),
        ]);

        return redirect()->route('tokens.index')
            ->with('success', 'تم إنشاء المفتاح. انسخه الآن — لن يظهر مرة أخرى.')
            ->with('plain_token', $plain);
    }

    /** DELETE /settings/tokens/{token} — admin may revoke any token; others only their own. */
    public function destroy(Request $request, ApiToken $token): RedirectResponse
    {
        if (! $request->user()->isAdmin() && $token->user_id !== $request->user()->id) {
            abort(403, 'لا يمكنك إلغاء مفتاح لا تملكه.');
        }

        $token->delete();

        return redirect()->route('tokens.index')
            ->with('success', 'تم إلغاء المفتاح.');
    }

    /**
     * POST /api/workflows/{workflow}/run — bearer-token API trigger.
     * No web auth/session: Authorization: Bearer <plain token>.
     * 401 bad/missing token, 404 unknown or inactive workflow, 202 run started.
     */
    public function trigger(Request $request, string $workflow): JsonResponse
    {
        $bearer = $request->bearerToken();

        if ($bearer === null || $bearer === '') {
            return response()->json(['message' => 'مطلوب مفتاح API صالح.'], 401);
        }

        $token = ApiToken::where('token', hash('sha256', $bearer))->first();

        if ($token === null) {
            return response()->json(['message' => 'مفتاح API غير صالح.'], 401);
        }

        $workflowModel = Workflow::find($workflow);

        if ($workflowModel === null || $workflowModel->status !== 'active') {
            return response()->json(['message' => 'سير العمل غير موجود أو غير مفعّل.'], 404);
        }

        $token->update(['last_used_at' => now()]);

        if (! class_exists(WorkflowEngine::class)) {
            return response()->json(['message' => 'محرك التنفيذ غير متاح بعد.'], 503);
        }

        $payload = $request->json()->all();
        if (! is_array($payload)) {
            $payload = [];
        }

        $run = app(WorkflowEngine::class)->run($workflowModel, $payload, 'api');

        $runId = $run instanceof \App\Models\Run ? $run->id : ($run['id'] ?? null);
        $status = $run instanceof \App\Models\Run ? $run->status : ($run['status'] ?? 'running');

        return response()->json(['run_id' => $runId, 'status' => $status], 202);
    }
}
