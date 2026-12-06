<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Settings keys the engine reads via Setting::get($key, $default).
     * Defaults here MUST match the engine worker's fallbacks:
     * max_attempts 3, backoff 1s, step_timeout 30, concurrency 5, retention 90.
     */
    public const KEYS = [
        'automation.max_attempts' => ['label' => 'الحد الأقصى لمحاولات إعادة الخطوة', 'default' => '3', 'min' => 0, 'max' => 10],
        'automation.retry_backoff_seconds' => ['label' => 'الانتظار بين المحاولات (ثوانٍ)', 'default' => '1', 'min' => 0, 'max' => 3600],
        'automation.step_timeout' => ['label' => 'مهلة الخطوة الواحدة (ثوانٍ)', 'default' => '30', 'min' => 1, 'max' => 600],
        'automation.concurrency_limit' => ['label' => 'حد التشغيل المتزامن', 'default' => '5', 'min' => 1, 'max' => 100],
        'automation.log_retention_days' => ['label' => 'الاحتفاظ بالسجلات (أيام)', 'default' => '90', 'min' => 1, 'max' => 3650],
    ];

    public function index(): View
    {
        $values = [];
        foreach (self::KEYS as $key => $meta) {
            $values[$key] = Setting::get($key, $meta['default']);
        }

        $webhookSecret = Setting::get('automation.webhook_secret', '');

        return view('settings.index', [
            'keys' => self::KEYS,
            'values' => $values,
            'webhookSecretSet' => $webhookSecret !== '',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (self::KEYS as $key => $meta) {
            $rules[$key] = ['required', 'integer', 'min:'.$meta['min'], 'max:'.$meta['max']];
        }

        $validated = $request->validate($rules);

        foreach ($validated as $key => $value) {
            Setting::set($key, (string) $value);
        }

        return redirect()->route('settings.index')
            ->with('success', 'تم حفظ الإعدادات بنجاح.');
    }

    public function rotateWebhookSecret(): RedirectResponse
    {
        $secret = 'whsec_'.bin2hex(random_bytes(16));
        Setting::set('automation.webhook_secret', $secret);

        return redirect()->route('settings.index')
            ->with('success', 'تم توليد مفتاح ويبهوك جديد.')
            ->with('webhook_secret', $secret);
    }
}
