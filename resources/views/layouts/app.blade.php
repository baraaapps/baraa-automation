<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'براعة أتمتة') — Baraa Automation</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-mark">⚙</div>
            <div>
                <div class="brand-name">براعة أتمتة</div>
                <div class="brand-sub">Baraa Automation</div>
            </div>
        </div>

        <nav>
            <div class="nav-label">القائمة الرئيسية</div>
            <a class="nav-link {{ request()->is('/') ? 'active' : '' }}" href="/"><span class="icon">🏠</span> لوحة التحكم</a>
            <a class="nav-link {{ request()->is('workflows*') ? 'active' : '' }}" href="/workflows"><span class="icon">🔀</span> سير العمل</a>
            <a class="nav-link {{ request()->is('runs*') ? 'active' : '' }}" href="/runs"><span class="icon">▶</span> التشغيلات</a>
            <a class="nav-link {{ request()->is('templates*') ? 'active' : '' }}" href="/templates"><span class="icon">📋</span> القوالب</a>
            <a class="nav-link {{ request()->is('apps*') ? 'active' : '' }}" href="/apps"><span class="icon">🧩</span> التطبيقات</a>
            <a class="nav-link {{ request()->is('teams*') ? 'active' : '' }}" href="/teams"><span class="icon">👥</span> الفرق</a>
            <a class="nav-link {{ request()->is('settings*') ? 'active' : '' }}" href="/settings"><span class="icon">⚙️</span> الإعدادات</a>
        </nav>

        <div class="spacer"></div>

        <div class="sidebar-user">
            <strong>{{ auth()->user()->name ?? '' }}</strong>
            {{ auth()->user()->email ?? '' }}
            <div>الدور: {{ auth()->user()->role ?? '' }}</div>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <h1>@yield('page-title', 'لوحة التحكم')</h1>
            <div class="topbar-user">
                <span class="avatar">{{ mb_substr(auth()->user()->name ?? '؟', 0, 1) }}</span>
                <span>{{ auth()->user()->name ?? '' }}</span>
                <form method="POST" action="{{ route('logout') }}" style="display:inline">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">تسجيل الخروج</button>
                </form>
            </div>
        </header>

        <main class="content">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-error">
                    <ul style="margin:0; padding-inline-start: 18px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
