<?php

namespace App\Http\Controllers;

use App\Models\Run;
use App\Models\Workflow;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function show(): View
    {
        $now = now();
        $from = $now->copy()->subDays(30)->startOfDay();

        $totalWorkflows = Workflow::count();

        $runsToday = Run::where('started_at', '>=', $now->copy()->startOfDay())->count();

        $recentRuns = Run::where('started_at', '>=', $from)->get(['status', 'duration_ms']);
        $totalRecent = $recentRuns->count();
        $successRecent = $recentRuns->where('status', 'success')->count();
        $successRate = $totalRecent > 0 ? round(($successRecent / $totalRecent) * 100, 1) : 0;

        $avgDurationMs = $totalRecent > 0
            ? (int) round($recentRuns->avg('duration_ms') ?? 0)
            : 0;

        // Runs per day, last 30 days (oldest → newest), bucketed in PHP so the
        // math is database-agnostic and empty days render as zero bars.
        $daily = [];
        for ($i = 29; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $daily[$day->format('Y-m-d')] = [
                'date' => $day->format('Y-m-d'),
                'label' => $day->format('d/m'),
                'total' => 0,
                'success' => 0,
                'failed' => 0,
            ];
        }

        foreach (Run::where('started_at', '>=', $from)->get(['started_at', 'status']) as $run) {
            $key = $run->started_at ? $run->started_at->format('Y-m-d') : null;
            if ($key === null || ! isset($daily[$key])) {
                continue;
            }
            $daily[$key]['total']++;
            if ($run->status === 'success') {
                $daily[$key]['success']++;
            } elseif ($run->status === 'failed') {
                $daily[$key]['failed']++;
            }
        }
        $daily = array_values($daily);

        $chartMax = max(1, collect($daily)->max('total'));

        $latestRuns = Run::with('workflow')->latest('started_at')->take(10)->get();

        $topWorkflows = Workflow::withCount('runs')
            ->orderByDesc('runs_count')
            ->take(5)
            ->get();

        return view('home', [
            'totalWorkflows' => $totalWorkflows,
            'runsToday' => $runsToday,
            'successRate' => $successRate,
            'avgDurationMs' => $avgDurationMs,
            'avgDurationHuman' => self::formatDuration($avgDurationMs),
            'daily' => $daily,
            'chartMax' => $chartMax,
            'latestRuns' => $latestRuns,
            'topWorkflows' => $topWorkflows,
        ]);
    }

    /** Human duration: >= 1000ms → "x.x ث", otherwise "y م.ث". */
    public static function formatDuration(?int $ms): string
    {
        $ms = $ms ?? 0;

        if ($ms >= 1000) {
            return number_format($ms / 1000, 1).' ث';
        }

        return $ms.' م.ث';
    }
}
