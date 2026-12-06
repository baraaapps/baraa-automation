@extends('layouts.app')

@section('title', 'لوحة التحكم')
@section('page-title', 'لوحة التحكم')

@section('content')
    <div class="card" style="margin-bottom: 18px;">
        <h2 style="margin-bottom: 6px;">أهلاً بك، {{ auth()->user()->name }}</h2>
        <p style="color: var(--muted); margin: 0;">هذه لوحة تحكم براعة أتمتة — مؤشرات سير العمل والتشغيلات خلال آخر 30 يوماً.</p>
    </div>

    <div class="grid grid-kpi" style="margin-bottom: 18px;">
        <div class="card kpi">
            <div class="kpi-label">سير العمل</div>
            <div class="kpi-value">{{ $totalWorkflows }}</div>
            <div class="kpi-hint">إجمالي سير العمل</div>
        </div>
        <div class="card kpi">
            <div class="kpi-label">تشغيلات اليوم</div>
            <div class="kpi-value">{{ $runsToday }}</div>
            <div class="kpi-hint">عدد التشغيلات منذ بداية اليوم</div>
        </div>
        <div class="card kpi">
            <div class="kpi-label">نسبة النجاح</div>
            <div class="kpi-value">{{ $successRate }}٪</div>
            <div class="kpi-hint">من التشغيلات خلال آخر 30 يوماً</div>
        </div>
        <div class="card kpi">
            <div class="kpi-label">متوسط المدة</div>
            <div class="kpi-value">{{ $avgDurationHuman }}</div>
            <div class="kpi-hint">متوسط مدة التشغيل خلال آخر 30 يوماً</div>
        </div>
    </div>

    <div class="grid" style="grid-template-columns: 1fr; margin-bottom: 18px;">
        <div class="card">
            <h3>التشغيلات خلال آخر 30 يوماً</h3>
            @if ($chartMax > 1 || collect($daily)->sum('total') > 0)
                {{-- Pure inline SVG bar chart — no CDN. Success (teal) stacked under failed (red). --}}
                <svg width="100%" height="180" viewBox="0 0 620 180" preserveAspectRatio="none" role="img" aria-label="رسم بياني للتشغيلات اليومية">
                    @foreach ($daily as $i => $day)
                        @php
                            $x = 6 + $i * 20;
                            $totalH = $day['total'] > 0 ? max(4, round($day['total'] / $chartMax * 130)) : 0;
                            $successH = $day['success'] > 0 ? max(2, round($day['success'] / $chartMax * 130)) : 0;
                            $failedH = $day['failed'] > 0 ? max(2, round($day['failed'] / $chartMax * 130)) : 0;
                            if ($successH + $failedH > $totalH) { $failedH = max(0, $totalH - $successH); }
                        @endphp
                        <rect x="{{ $x }}" y="{{ 150 - $successH }}" width="14" height="{{ $successH }}" fill="#14b8a6">
                            <title>{{ $day['date'] }}: {{ $day['success'] }} ناجحة</title>
                        </rect>
                        <rect x="{{ $x }}" y="{{ 150 - $successH - $failedH }}" width="14" height="{{ $failedH }}" fill="#dc2626">
                            <title>{{ $day['date'] }}: {{ $day['failed'] }} فاشلة</title>
                        </rect>
                        @if ($i % 5 === 0)
                            <text x="{{ $x + 7 }}" y="168" text-anchor="middle" font-size="9" fill="#64748b">{{ $day['label'] }}</text>
                        @endif
                    @endforeach
                    <line x1="0" y1="150" x2="620" y2="150" stroke="#e2e8f0" stroke-width="1" />
                </svg>
                <p style="font-size: 13px; color: var(--muted); margin: 8px 0 0;">
                    <span style="color: #0d9488;">■</span> ناجحة
                    &nbsp;&nbsp;<span style="color: #dc2626;">■</span> فاشلة
                    &nbsp;&nbsp;— النجاح مقابل الفشل لكل يوم (الأعمدة مكدّسة).
                </p>
            @else
                <p style="color: var(--muted);">لا توجد تشغيلات خلال آخر 30 يوماً بعد — ستظهر الرسوم البيانية هنا بعد أول تشغيل.</p>
            @endif
        </div>
    </div>

    <div class="grid" style="grid-template-columns: 2fr 1fr;">
        <div class="card">
            <h3>أحدث التشغيلات</h3>
            @if ($latestRuns->isEmpty())
                <p style="color: var(--muted);">لا توجد تشغيلات بعد.</p>
            @else
                <table class="table">
                    <thead>
                        <tr><th>سير العمل</th><th>الحالة</th><th>المدة</th><th>بدأ في</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($latestRuns as $run)
                            <tr>
                                <td>{{ $run->workflow->name ?? '—' }}</td>
                                <td>
                                    @if ($run->status === 'success')
                                        <span class="badge badge-success">ناجح</span>
                                    @elseif ($run->status === 'failed')
                                        <span class="badge badge-danger">فاشل</span>
                                    @elseif ($run->status === 'partial')
                                        <span class="badge badge-warning">جزئي</span>
                                    @else
                                        <span class="badge badge-info">قيد التشغيل</span>
                                    @endif
                                </td>
                                <td>{{ \App\Http\Controllers\DashboardController::formatDuration($run->duration_ms) }}</td>
                                <td>{{ $run->started_at ? $run->started_at->format('Y-m-d H:i') : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="card">
            <h3>أكثر سير العمل تشغيلاً</h3>
            @if ($topWorkflows->isEmpty())
                <p style="color: var(--muted);">لا توجد سير عمل بعد.</p>
            @else
                <table class="table">
                    <thead>
                        <tr><th>سير العمل</th><th>التشغيلات</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($topWorkflows as $workflow)
                            <tr>
                                <td>{{ $workflow->name }}</td>
                                <td>{{ $workflow->runs_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
@endsection
