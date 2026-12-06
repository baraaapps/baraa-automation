@extends('layouts.app')

@section('title', 'الإشعارات')
@section('page-title', 'الإشعارات')

@section('content')
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
            <h2 style="margin: 0;">إشعاراتك</h2>
            @if ($notifications->whereNull('read_at')->isNotEmpty())
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">تعليم الكل كمقروء</button>
                </form>
            @endif
        </div>

        @if ($notifications->isEmpty())
            <p style="color: var(--muted);">لا توجد إشعارات بعد.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>الإشعار</th><th>النوع</th><th>التاريخ</th><th>الحالة</th></tr>
                </thead>
                <tbody>
                    @foreach ($notifications as $notification)
                        <tr style="{{ $notification->read_at ? '' : 'font-weight: 700;' }}">
                            <td>
                                <div>{{ $notification->title }}</div>
                                @if ($notification->body)
                                    <div style="font-weight: 400; color: var(--muted); font-size: 13px;">{{ $notification->body }}</div>
                                @endif
                            </td>
                            <td>{{ $notification->type }}</td>
                            <td>{{ $notification->created_at ? $notification->created_at->format('Y-m-d H:i') : '—' }}</td>
                            <td>
                                @if ($notification->read_at)
                                    <span class="badge badge-muted">مقروء</span>
                                @else
                                    <span class="badge badge-info">غير مقروء</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
