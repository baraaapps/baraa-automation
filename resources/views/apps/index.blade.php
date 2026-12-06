@extends('layouts.app')

@section('title', 'التطبيقات')
@section('page-title', 'التطبيقات')

@section('content')
    <div class="card" style="margin-bottom: 18px;">
        <h2 style="margin-bottom: 6px;">التطبيقات والمحفّزات</h2>
        <p style="color: var(--muted); margin: 0;">التطبيقات المدمجة في براعة أتمتة: محفّزات تبدأ سير العمل وأكشنات تنفّذ الخطوات. التطبيقات الموسومة «محلي/تجريبي» تعمل على بيانات وهمية دون أي خدمة خارجية.</p>
    </div>

    <div class="grid" style="grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));">
        @foreach ($apps as $app)
            <div class="card">
                <div style="display: flex; gap: 12px; align-items: center; margin-bottom: 10px;">
                    {!! $app['icon'] !!}
                    <div>
                        <strong style="font-size: 16px;">{{ $app['name'] }}</strong>
                        <div style="font-size: 13px; color: var(--muted);">{{ $app['name_ar'] }}</div>
                    </div>
                </div>
                <p style="color: var(--muted); font-size: 14px; margin: 0 0 12px;">{{ $app['description'] }}</p>
                <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 12px;">
                    @if ($app['type'] === 'trigger')
                        <span class="badge badge-info">{{ $app['type_label'] }}</span>
                    @else
                        <span class="badge badge-success">{{ $app['type_label'] }}</span>
                    @endif
                    @if ($app['is_demo'])
                        <span class="badge badge-warning">محلي/تجريبي</span>
                    @endif
                </div>
                <div style="font-size: 13px;">
                    <strong>الإجراءات:</strong>
                    <ul style="margin: 6px 0 0; padding-inline-start: 18px;">
                        @foreach ($app['actions'] as $action)
                            <li>{{ $action }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endforeach
    </div>
@endsection
