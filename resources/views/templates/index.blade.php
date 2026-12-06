@extends('layouts.app')

@section('title', 'القوالب')
@section('page-title', 'قوالب سير العمل')

@section('content')
<div class="card" style="margin-bottom: 18px;">
    <p style="margin:0;">قوالب جاهزة تبدأ منها بسرعة — اختر قالبًا وسيُنشأ سير عمل جديد كمسودة يمكنك تعديله من المنشئ المرئي.</p>
</div>

<div class="grid" style="grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));">
    @forelse ($templates as $template)
        <div class="card">
            <span class="badge badge-info">{{ $template->category }}</span>
            <h3 style="margin:10px 0 6px;">{{ $template->name }}</h3>
            <p style="color:var(--muted); font-size:14px;">{{ $template->description }}</p>
            <p style="font-size:13px;">المُشغِّل: <strong>{{ $template->definition['trigger']['type'] ?? '—' }}</strong> · الخطوات: <strong>{{ count($template->definition['nodes'] ?? []) }}</strong></p>
            <div style="display:flex; gap:8px;">
                <a href="{{ route('templates.show', $template) }}" class="btn btn-secondary btn-sm">التفاصيل</a>
                @if(auth()->user()?->canDo('workflows.build'))
                <form method="POST" action="{{ route('templates.use', $template) }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-sm">استخدام القالب</button>
                </form>
                @endif
            </div>
        </div>
    @empty
        <div class="card"><p>لا توجد قوالب بعد.</p></div>
    @endforelse
</div>
@endsection
