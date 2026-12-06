@extends('layouts.app')

@section('title', 'التشغيلات')
@section('page-title', 'التشغيلات')

@section('content')
<div class="card">
    <form method="GET" action="{{ route('runs.index') }}" style="display:flex; gap:10px; flex-wrap:wrap; align-items:end;">
        <div class="form-group" style="margin:0">
            <label>سير العمل</label>
            <select name="workflow_id" class="form-control">
                <option value="">الكل</option>
                @foreach ($workflows as $w)
                    <option value="{{ $w->id }}" {{ request('workflow_id') == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group" style="margin:0">
            <label>الحالة</label>
            <select name="status" class="form-control">
                <option value="">الكل</option>
                @foreach (['running' => 'قيد التشغيل', 'success' => 'ناجح', 'partial' => 'جزئي', 'failed' => 'فاشل'] as $value => $label)
                    <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group" style="margin:0">
            <label>من تاريخ</label>
            <input type="date" name="from" value="{{ request('from') }}" class="form-control">
        </div>
        <div class="form-group" style="margin:0">
            <label>إلى تاريخ</label>
            <input type="date" name="to" value="{{ request('to') }}" class="form-control">
        </div>
        <button type="submit" class="btn">تصفية</button>
        <a href="{{ route('runs.index') }}" class="btn btn-secondary">إعادة تعيين</a>
    </form>
</div>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>سير العمل</th>
                <th>الإصدار</th>
                <th>المُشغّل</th>
                <th>الحالة</th>
                <th>المدة</th>
                <th>بدأ في</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($runs as $run)
                <tr>
                    <td>{{ $run->id }}</td>
                    <td>{{ $run->workflow->name ?? '—' }}</td>
                    <td><span class="badge badge-info">v{{ $run->version }}</span></td>
                    <td>{{ $run->trigger_type }}</td>
                    <td>
                        @if ($run->status === 'success')
                            <span class="badge badge-success">ناجح</span>
                        @elseif ($run->status === 'failed')
                            <span class="badge badge-danger">فاشل</span>
                        @elseif ($run->status === 'partial')
                            <span class="badge badge-warning">جزئي</span>
                        @else
                            <span class="badge badge-muted">قيد التشغيل</span>
                        @endif
                    </td>
                    <td>{{ $run->duration_ms !== null ? $run->duration_ms.' ms' : '—' }}</td>
                    <td>{{ $run->started_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                    <td><a href="{{ route('runs.show', $run) }}" class="btn btn-secondary btn-sm">التفاصيل</a></td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center; color:var(--hatch-widget-muted, #888);">لا توجد تشغيلات بعد.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $runs->links() }}
</div>
@endsection
