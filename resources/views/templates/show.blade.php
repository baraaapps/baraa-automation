@extends('layouts.app')

@section('title', $template->name)
@section('page-title', $template->name)

@section('content')
<div class="card" style="margin-bottom: 18px;">
    <span class="badge badge-info">{{ $template->category }}</span>
    <p style="margin-top:10px;">{{ $template->description }}</p>
    <div style="display:flex; gap:10px;">
        @if(auth()->user()?->canDo('workflows.build'))
        <form method="POST" action="{{ route('templates.use', $template) }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn">استخدام القالب</button>
        </form>
        @endif
        <a href="{{ route('templates.index') }}" class="btn btn-secondary">رجوع للقوالب</a>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0;">معاينة التعريف</h3>
    <p><strong>المُشغِّل:</strong> {{ $template->definition['trigger']['type'] ?? '—' }}</p>
    @if (! empty($template->definition['nodes']))
        <ol>
            @foreach ($template->definition['nodes'] as $node)
                <li>
                    <strong>{{ $node['label'] ?? $node['type'] }}</strong>
                    <span class="badge badge-info">{{ $node['type'] }}</span>
                    @if (($node['type'] ?? '') === 'condition')
                        <span style="color:var(--muted); font-size:13px;">(صحيح: {{ count($node['true_nodes'] ?? []) }} خطوة · خطأ: {{ count($node['false_nodes'] ?? []) }} خطوة)</span>
                    @endif
                    @if (($node['type'] ?? '') === 'loop')
                        <span style="color:var(--muted); font-size:13px;">(داخل التكرار: {{ count($node['sub_nodes'] ?? []) }} خطوة)</span>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
    <pre dir="ltr" style="background:#f8fafc; padding:12px; border-radius:8px; overflow:auto; max-height:420px; font-size:12px;">{{ json_encode($template->definition, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
</div>
@endsection
