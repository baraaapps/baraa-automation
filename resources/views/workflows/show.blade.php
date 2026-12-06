@extends('layouts.app')

@section('title', $workflow->name)
@section('page-title', $workflow->name)

@section('content')
<div class="grid grid-kpi" style="margin-bottom: 18px;">
    <div class="card kpi">
        <div class="kpi-label">الحالة</div>
        <div class="kpi-value" style="font-size:22px;">
            @if ($workflow->status === 'active')
                <span class="badge badge-success">نشط</span>
            @elseif ($workflow->status === 'paused')
                <span class="badge badge-warning">متوقف مؤقتًا</span>
            @else
                <span class="badge badge-muted">مسودة</span>
            @endif
        </div>
    </div>
    <div class="card kpi">
        <div class="kpi-label">الإصدار الحالي</div>
        <div class="kpi-value">{{ $workflow->version }}</div>
    </div>
    <div class="card kpi">
        <div class="kpi-label">عدد الخطوات</div>
        <div class="kpi-value">{{ count($workflow->definition['nodes'] ?? []) }}</div>
    </div>
    <div class="card kpi">
        <div class="kpi-label">التشغيلات</div>
        <div class="kpi-value">{{ $runs->count() }}</div>
    </div>
</div>

<div class="card" style="margin-bottom: 18px;">
    <p style="margin-top:0;">{{ $workflow->description ?: 'لا يوجد وصف.' }}</p>
    <p style="color:var(--muted); font-size:13px;">المالك: {{ $workflow->user->name ?? '—' }} · أُنشئ: {{ $workflow->created_at?->format('Y-m-d H:i') }} · آخر تحديث: {{ $workflow->updated_at?->format('Y-m-d H:i') }}</p>

    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        @if(auth()->user()?->canDo('workflows.build'))
        <a href="{{ route('workflows.builder', $workflow) }}" class="btn">فتح المنشئ المرئي</a>
        <a href="{{ route('workflows.edit', $workflow) }}" class="btn btn-secondary">تعديل</a>
        <form method="POST" action="{{ route('workflows.toggle', $workflow) }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn btn-secondary">{{ $workflow->status === 'active' ? 'إيقاف مؤقت' : 'تفعيل' }}</button>
        </form>
        <form method="POST" action="{{ route('workflows.duplicate', $workflow) }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn btn-secondary">نسخ</button>
        </form>
        @endif
        <a href="{{ route('workflows.export', $workflow) }}" class="btn btn-secondary">تصدير JSON</a>
        @if(auth()->user()?->isAdmin() || $workflow->user_id === auth()->id())
        <form method="POST" action="{{ route('workflows.destroy', $workflow) }}" style="display:inline;" onsubmit="return confirm('هل أنت متأكد من حذف سير العمل؟');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">حذف</button>
        </form>
        @endif
        <a href="{{ route('workflows.index') }}" class="btn btn-secondary">رجوع للقائمة</a>
    </div>
</div>

<div class="grid" style="grid-template-columns: 1fr 1fr;">
    <div class="card">
        <h3 style="margin-top:0;">المُشغِّل</h3>
        @php $trigger = $workflow->triggers->first(); @endphp
        @if ($trigger)
            <p><strong>النوع:</strong>
                @if ($trigger->type === 'webhook') ويبهوك
                @elseif ($trigger->type === 'schedule') مجدول
                @elseif ($trigger->type === 'event') حدث داخلي
                @else يدوي @endif
            </p>
            <p><strong>الإعدادات:</strong></p>
            <pre dir="ltr" style="background:#f8fafc; padding:12px; border-radius:8px; overflow:auto;">{{ json_encode($trigger->config, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
            @if ($trigger->type === 'webhook')
                <p><strong>رابط الويبهوك:</strong></p>
                <code dir="ltr" style="word-break:break-all;">{{ url('/webhooks/'.$trigger->webhook_key) }}</code>
                <p style="color:var(--muted); font-size:13px;">المفتاح: <code dir="ltr">{{ $trigger->webhook_key }}</code></p>
            @endif
        @else
            <p>لا يوجد مُشغِّل مسجَّل.</p>
        @endif
    </div>

    <div class="card">
        <h3 style="margin-top:0;">ملخص التعريف</h3>
        <p><strong>نوع المُشغِّل في التعريف:</strong> {{ $workflow->definition['trigger']['type'] ?? '—' }}</p>
        <p><strong>الخطوات:</strong></p>
        @if (! empty($workflow->definition['nodes']))
            <ol>
                @foreach ($workflow->definition['nodes'] as $node)
                    <li><strong>{{ $node['label'] ?? $node['type'] }}</strong> <span class="badge badge-info">{{ $node['type'] }}</span></li>
                @endforeach
            </ol>
        @else
            <p>لا توجد خطوات بعد — أضفها من المنشئ المرئي.</p>
        @endif
    </div>
</div>

<div class="grid" style="grid-template-columns: 1fr 1fr; margin-top: 18px;">
    <div class="card">
        <h3 style="margin-top:0;">الإصدارات</h3>
        <table class="table">
            <thead><tr><th>الإصدار</th><th>أُنشئ بواسطة</th><th>التاريخ</th></tr></thead>
            <tbody>
                @forelse ($workflow->versions as $version)
                    <tr>
                        <td>الإصدار {{ $version->version }} @if ($version->version === $workflow->version) <span class="badge badge-success">الحالي</span> @endif</td>
                        <td>{{ $version->creator->name ?? '—' }}</td>
                        <td>{{ $version->created_at?->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">لا توجد إصدارات.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">أحدث التشغيلات</h3>
        @if ($runs->isNotEmpty())
            <table class="table">
                <thead><tr><th>#</th><th>الحالة</th><th>المُشغِّل</th><th>بدأ</th></tr></thead>
                <tbody>
                    @foreach ($runs as $run)
                        <tr>
                            <td>{{ $run->id }}</td>
                            <td>
                                @if ($run->status === 'success') <span class="badge badge-success">ناجح</span>
                                @elseif ($run->status === 'failed') <span class="badge badge-danger">فاشل</span>
                                @elseif ($run->status === 'partial') <span class="badge badge-warning">جزئي</span>
                                @else <span class="badge badge-info">قيد التنفيذ</span> @endif
                            </td>
                            <td>{{ $run->trigger_type }}</td>
                            <td>{{ $run->started_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p>لا توجد تشغيلات بعد.</p>
        @endif
    </div>
</div>
@endsection
