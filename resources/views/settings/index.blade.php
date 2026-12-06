@extends('layouts.app')

@section('title', 'الإعدادات')
@section('page-title', 'الإعدادات')

@section('content')
    @if (session('webhook_secret'))
        <div class="alert alert-success">
            <strong>مفتاح الويبهوك الجديد (يظهر مرة واحدة فقط):</strong>
            <code style="direction: ltr; unicode-bidi: embed;">{{ session('webhook_secret') }}</code>
            — انسخه واحفظه الآن.
        </div>
    @endif

    <div class="card" style="margin-bottom: 18px;">
        <h2 style="margin-bottom: 6px;">إعدادات الأتمتة</h2>
        <p style="color: var(--muted);">هذه القيم يقرأها محرك التنفيذ عند كل تشغيل. القيم الافتراضية: محاولات 3، انتظار 1 ث، مهلة الخطوة 30 ث، تزامن 5، احتفاظ بالسجلات 90 يوماً.</p>

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @foreach ($keys as $key => $meta)
                <div class="form-group">
                    <label for="field-{{ $loop->index }}">{{ $meta['label'] }}</label>
                    <input type="number" id="field-{{ $loop->index }}" name="{{ $key }}" class="form-control"
                           value="{{ old($key, $values[$key]) }}" min="{{ $meta['min'] }}" max="{{ $meta['max'] }}" required>
                    <small style="color: var(--muted);">المفتاح: <code style="direction: ltr;">{{ $key }}</code> — الافتراضي: {{ $meta['default'] }}</small>
                </div>
            @endforeach
            <button type="submit" class="btn">حفظ الإعدادات</button>
            <a href="{{ route('tokens.index') }}" class="btn btn-secondary">مفاتيح API</a>
        </form>
    </div>

    <div class="card" style="margin-bottom: 18px;">
        <h3>مفتاح الويبهوك</h3>
        <p style="color: var(--muted);">
            @if ($webhookSecretSet)
                مفتاح الويبهوك مضبوط حالياً. تدويره يلغي المفتاح القديم فوراً — حدّث أي تكامل يستخدمه.
            @else
                لم يتم توليد مفتاح ويبهوك بعد.
            @endif
        </p>
        <form method="POST" action="{{ route('settings.rotate-webhook-secret') }}">
            @csrf
            <button type="submit" class="btn btn-secondary">تدوير مفتاح الويبهوك</button>
        </form>
    </div>

    <div class="card">
        <h3>ملاحظات بيئة العرض</h3>
        <ul style="color: var(--muted); font-size: 14px; margin: 0; padding-inline-start: 18px;">
            <li>البريد الإلكتروني يستخدم log driver في النسخة التجريبية — الرسائل تُسجَّل ولا تُرسَل فعلياً.</li>
            <li>قائمة الانتظار (queue) تعمل بنمط sync في النسخة التجريبية — المهام تنفَّذ فوراً ضمن الطلب.</li>
        </ul>
    </div>
@endsection
