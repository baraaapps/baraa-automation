<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل الدخول — براعة أتمتة</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <div class="brand-mark">⚙</div>
            <h1>براعة أتمتة</h1>
            <p>محرك أتمتة سير العمل — Baraa Automation</p>
        </div>
        <div class="auth-body">
            @if ($errors->any())
                <div class="alert alert-error">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="form-group">
                    <label for="email">البريد الإلكتروني</label>
                    <input id="email" type="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus dir="ltr" style="text-align:left">
                </div>
                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <input id="password" type="password" name="password" class="form-control" required>
                </div>
                <div class="form-group" style="display:flex; align-items:center; gap:8px;">
                    <input type="checkbox" name="remember" id="remember" value="1">
                    <label for="remember" style="margin:0; font-weight:400;">تذكرني</label>
                </div>
                <button type="submit" class="btn" style="width:100%; justify-content:center;">تسجيل الدخول</button>
            </form>

            <div class="demo-logins">
                <strong>حسابات تجريبية:</strong><br>
                مدير: <code>admin@baraaapps.com</code> / <code>admin123</code><br>
                محرر: <code>editor@baraaapps.com</code> / <code>editor123</code><br>
                مشاهد: <code>viewer@baraaapps.com</code> / <code>viewer123</code>
            </div>
        </div>
        <div class="auth-footer">© 2026 براعة — Baraa · جميع الحقوق محفوظة</div>
    </div>
</div>
</body>
</html>
