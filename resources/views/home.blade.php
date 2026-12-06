@extends('layouts.app')

@section('title', 'لوحة التحكم')
@section('page-title', 'لوحة التحكم')

@section('content')
    {{-- WORKER4: replace dashboard --}}
    <div class="card" style="margin-bottom: 18px;">
        <h2 style="margin-bottom: 6px;">أهلاً بك، {{ auth()->user()->name }} 👋</h2>
        <p style="color: var(--muted); margin: 0;">هذه لوحة تحكم براعة أتمتة — محرك أتمتة سير العمل. سيتم استبدال هذه الصفحة بلوحة تحكم كاملة (مؤشرات، رسوم بيانية، أحدث التشغيلات) من قبل عامل لوحة التحكم.</p>
    </div>

    <div class="grid grid-kpi">
        <div class="card kpi">
            <div class="kpi-label">سير العمل</div>
            <div class="kpi-value">—</div>
            <div class="kpi-hint">إجمالي سير العمل</div>
        </div>
        <div class="card kpi">
            <div class="kpi-label">تشغيلات اليوم</div>
            <div class="kpi-value">—</div>
            <div class="kpi-hint">عدد التشغيلات خلال 24 ساعة</div>
        </div>
        <div class="card kpi">
            <div class="kpi-label">نسبة النجاح</div>
            <div class="kpi-value">—</div>
            <div class="kpi-hint">من إجمالي التشغيلات</div>
        </div>
        <div class="card kpi">
            <div class="kpi-label">متوسط المدة</div>
            <div class="kpi-value">—</div>
            <div class="kpi-hint">متوسط مدة التشغيل (مللي ثانية)</div>
        </div>
    </div>
@endsection
