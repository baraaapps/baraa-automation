@extends('layouts.app')

@section('title', 'مفاتيح API')
@section('page-title', 'مفاتيح API')

@section('content')
    @if ($plainToken)
        <div class="alert alert-success">
            <strong>مفتاحك الجديد (يظهر مرة واحدة فقط — انسخه الآن):</strong><br>
            <code style="direction: ltr; unicode-bidi: embed; word-break: break-all;">{{ $plainToken }}</code>
        </div>
    @endif

    <div class="card" style="margin-bottom: 18px;">
        <h2 style="margin-bottom: 6px;">إنشاء مفتاح API</h2>
        <p style="color: var(--muted);">يُستخدم المفتاح لتشغيل سير العمل عبر <code style="direction: ltr;">POST /api/workflows/{id}/run</code> مع ترويسة <code style="direction: ltr;">Authorization: Bearer &lt;token&gt;</code>. يُخزَّن المفتاح مشفّراً (sha256) ولا يمكن استرجاعه بعد إغلاق هذه الصفحة.</p>
        <form method="POST" action="{{ route('tokens.store') }}" style="display: flex; gap: 8px;">
            @csrf
            <input type="text" name="name" class="form-control" placeholder="اسم المفتاح (مثال: تكامل المتجر)" required maxlength="255" style="max-width: 320px;">
            <button type="submit" class="btn">إنشاء مفتاح</button>
        </form>
    </div>

    <div class="card">
        <h3>المفاتيح الحالية</h3>
        @if ($tokens->isEmpty())
            <p style="color: var(--muted);">لا توجد مفاتيح بعد.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>الاسم</th><th>المالك</th><th>أُنشئ في</th><th>آخر استخدام</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($tokens as $token)
                        <tr>
                            <td>{{ $token->name }}</td>
                            <td>{{ $token->user->name ?? '—' }}</td>
                            <td>{{ $token->created_at ? $token->created_at->format('Y-m-d H:i') : '—' }}</td>
                            <td>{{ $token->last_used_at ? $token->last_used_at->format('Y-m-d H:i') : 'لم يُستخدم بعد' }}</td>
                            <td>
                                <form method="POST" action="{{ route('tokens.destroy', $token) }}" onsubmit="return confirm('إلغاء هذا المفتاح نهائياً؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">إلغاء</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
