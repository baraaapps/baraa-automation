@extends('layouts.app')

@section('title', 'سير العمل')
@section('page-title', 'سير العمل')

@section('content')
<div class="card" style="margin-bottom: 18px;">
    <form method="GET" action="{{ route('workflows.index') }}" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
        <div class="form-group" style="margin:0; flex:1; min-width:200px;">
            <label for="search">بحث بالاسم</label>
            <input type="text" id="search" name="search" class="form-control" value="{{ request('search') }}" placeholder="ابحث عن سير عمل...">
        </div>
        <div class="form-group" style="margin:0;">
            <label for="status">الحالة</label>
            <select id="status" name="status" class="form-control">
                <option value="">كل الحالات</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>نشط</option>
                <option value="paused" {{ request('status') === 'paused' ? 'selected' : '' }}>متوقف مؤقتًا</option>
                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>مسودة</option>
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">بحث</button>
        @if(auth()->user()?->canDo('workflows.build'))
        <a href="{{ route('workflows.create') }}" class="btn">+ سير عمل جديد</a>
        @endif
    </form>
</div>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <h3 style="margin:0;">القائمة ({{ $workflows->total() }})</h3>
        @if(auth()->user()?->canDo('workflows.build'))
        <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('import-box').style.display = document.getElementById('import-box').style.display === 'none' ? 'block' : 'none';">استيراد JSON</button>
        @endif
    </div>

    @if(auth()->user()?->canDo('workflows.build'))
    <div id="import-box" style="display:none; margin-bottom:16px; padding:14px; border:1px dashed var(--border); border-radius:10px;">
        <form method="POST" action="{{ route('workflows.import') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label for="import_json">الصق JSON المُصدَّر</label>
                <textarea id="import_json" name="import_json" class="form-control" rows="4" dir="ltr" placeholder='{"name": "...", "definition": {...}}'></textarea>
            </div>
            <div class="form-group">
                <label for="import_file">أو ارفع ملف JSON</label>
                <input type="file" id="import_file" name="import_file" class="form-control" accept=".json,application/json">
            </div>
            <button type="submit" class="btn btn-sm">استيراد كمسودة</button>
        </form>
    </div>
    @endif

    <table class="table">
        <thead>
            <tr>
                <th>الاسم</th>
                <th>الحالة</th>
                <th>الإصدار</th>
                <th>التشغيلات</th>
                <th>المالك</th>
                <th>آخر تحديث</th>
                <th>إجراءات</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($workflows as $workflow)
                <tr>
                    <td><a href="{{ route('workflows.show', $workflow) }}">{{ $workflow->name }}</a></td>
                    <td>
                        @if ($workflow->status === 'active')
                            <span class="badge badge-success">نشط</span>
                        @elseif ($workflow->status === 'paused')
                            <span class="badge badge-warning">متوقف مؤقتًا</span>
                        @else
                            <span class="badge badge-muted">مسودة</span>
                        @endif
                    </td>
                    <td>الإصدار {{ $workflow->version }}</td>
                    <td>{{ $workflow->runs_count }}</td>
                    <td>{{ $workflow->user->name ?? '—' }}</td>
                    <td>{{ $workflow->updated_at?->format('Y-m-d H:i') }}</td>
                    <td style="white-space:nowrap;">
                        <a href="{{ route('workflows.show', $workflow) }}" class="btn btn-secondary btn-sm">عرض</a>
                        @if(auth()->user()?->canDo('workflows.build'))
                        <a href="{{ route('workflows.builder', $workflow) }}" class="btn btn-secondary btn-sm">المنشئ</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">لا توجد سير عمل بعد.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top:14px;">{{ $workflows->links() }}</div>
</div>
@endsection
