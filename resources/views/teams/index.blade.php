@extends('layouts.app')

@section('title', 'الفرق')
@section('page-title', 'الفرق والأدوار')

@section('content')
    <div class="card">
        <h2 style="margin-bottom: 6px;">أعضاء الفريق</h2>
        <p style="color: var(--muted);">الأدوار: مدير (كل الصلاحيات)، محرر (بناء وتشغيل سير العمل)، مشاهد (عرض فقط). تغيير الدور متاح للمدير فقط.</p>

        @if ($users->isEmpty())
            <p style="color: var(--muted);">لا يوجد أعضاء بعد.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>الاسم</th><th>البريد الإلكتروني</th><th>الدور</th><th>سير العمل المملوكة</th><th>انضم في</th><th>تغيير الدور</th></tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td style="direction: ltr; text-align: right;">{{ $user->email }}</td>
                            <td>
                                @if ($user->role === 'admin')
                                    <span class="badge badge-danger">مدير</span>
                                @elseif ($user->role === 'editor')
                                    <span class="badge badge-info">محرر</span>
                                @else
                                    <span class="badge badge-muted">مشاهد</span>
                                @endif
                            </td>
                            <td>{{ $user->workflows_count }}</td>
                            <td>{{ $user->created_at ? $user->created_at->format('Y-m-d') : '—' }}</td>
                            <td>
                                @if ($user->id !== auth()->id())
                                    <form method="POST" action="{{ route('teams.role', $user) }}" style="display: flex; gap: 6px;">
                                        @csrf
                                        <select name="role" class="form-control" style="width: auto; padding: 6px 10px;">
                                            <option value="admin" {{ $user->role === 'admin' ? 'selected' : '' }}>مدير</option>
                                            <option value="editor" {{ $user->role === 'editor' ? 'selected' : '' }}>محرر</option>
                                            <option value="viewer" {{ $user->role === 'viewer' ? 'selected' : '' }}>مشاهد</option>
                                        </select>
                                        <button type="submit" class="btn btn-secondary btn-sm">حفظ</button>
                                    </form>
                                @else
                                    <span style="color: var(--muted); font-size: 13px;">أنت</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
