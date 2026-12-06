@extends('layouts.app')

@section('title', 'تشغيل #'.$run->id)
@section('page-title', 'تشغيل #'.$run->id.' — '.$run->workflow->name)

@section('content')
<div class="card">
    <div style="display:flex; gap:24px; flex-wrap:wrap;">
        <div><strong>الحالة:</strong>
            @if ($run->status === 'success')
                <span class="badge badge-success">ناجح</span>
            @elseif ($run->status === 'failed')
                <span class="badge badge-danger">فاشل</span>
            @elseif ($run->status === 'partial')
                <span class="badge badge-warning">جزئي</span>
            @else
                <span class="badge badge-muted">قيد التشغيل</span>
            @endif
        </div>
        <div><strong>الإصدار:</strong> <span class="badge badge-info">v{{ $run->version }}</span></div>
        <div><strong>المُشغّل:</strong> {{ $run->trigger_type }}</div>
        <div><strong>المدة:</strong> {{ $run->duration_ms !== null ? $run->duration_ms.' ms' : '—' }}</div>
        <div><strong>بدأ:</strong> {{ $run->started_at?->format('Y-m-d H:i:s') ?? '—' }}</div>
        <div><strong>انتهى:</strong> {{ $run->finished_at?->format('Y-m-d H:i:s') ?? '—' }}</div>
    </div>

    @if ($run->error)
        <div class="alert alert-error" style="margin-top:12px;">{{ $run->error }}</div>
    @endif

    <div style="margin-top:12px;">
        <strong>الحمولة (Payload):</strong>
        <pre dir="ltr" style="text-align:left;">{{ json_encode($run->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
    </div>

    <a href="{{ route('runs.index') }}" class="btn btn-secondary">← كل التشغيلات</a>
</div>

<div class="card">
    <h3 style="margin-top:0;">خطوات التنفيذ</h3>

    @forelse ($run->steps as $step)
        <div style="{{ $step->parent_step_id ? 'margin-inline-start: 32px;' : '' }} border:1px solid var(--hatch-widget-border, #e5e7eb); border-radius:8px; padding:12px; margin-bottom:10px;">
            <div style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
                <strong>{{ $step->parent_step_id ? '↳ ' : '' }}عقدة {{ $step->node_id }}</strong>
                <span class="badge badge-info">{{ $step->app }} / {{ $step->action }}</span>
                @if ($step->status === 'success')
                    <span class="badge badge-success">ناجح</span>
                @elseif ($step->status === 'failed')
                    <span class="badge badge-danger">فاشل</span>
                @elseif ($step->status === 'running')
                    <span class="badge badge-warning">قيد التشغيل</span>
                @else
                    <span class="badge badge-muted">{{ $step->status }}</span>
                @endif
                <span>المحاولات: {{ $step->attempts }}</span>
                <span>المدة: {{ $step->duration_ms !== null ? $step->duration_ms.' ms' : '—' }}</span>
            </div>

            @if ($step->error)
                <div class="alert alert-error" style="margin-top:8px;">{{ $step->error }}</div>
            @endif

            <details style="margin-top:8px;">
                <summary>الإدخال / الإخراج</summary>
                <div class="grid" style="grid-template-columns:1fr 1fr; gap:12px; margin-top:8px;">
                    <div>
                        <strong>الإدخال</strong>
                        <pre dir="ltr" style="text-align:left;">{{ json_encode($step->input, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                    <div>
                        <strong>الإخراج</strong>
                        <pre dir="ltr" style="text-align:left;">{{ json_encode($step->output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                </div>
            </details>
        </div>
    @empty
        <p>لا توجد خطوات مسجلة لهذا التشغيل.</p>
    @endforelse
</div>
@endsection
