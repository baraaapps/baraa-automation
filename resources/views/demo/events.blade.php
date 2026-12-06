@extends('layouts.app')

@section('title', 'الأحداث التجريبية')
@section('page-title', 'الأحداث التجريبية')

@section('content')
<div class="card">
    <p>أطلق حدثًا داخليًا (مثل إنشاء طلب) لتشغيل كل سير عمل نشط يستمع لذلك الحدث.</p>

    <form method="POST" action="{{ route('demo.events.fire') }}" style="display:flex; gap:10px; flex-wrap:wrap; align-items:end;">
        @csrf
        <div class="form-group" style="margin:0">
            <label>الحدث</label>
            <select name="event" class="form-control">
                @foreach ($events as $event)
                    <option value="{{ $event }}">{{ $event }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group" style="margin:0">
            <label>الطلب (اختياري)</label>
            <select name="order_id" class="form-control">
                <option value="">— بدون طلب —</option>
                @foreach ($orders as $order)
                    <option value="{{ $order->id }}">{{ $order->order_number }} — {{ $order->customer_name }} ({{ $order->total }} ر.س)</option>
                @endforeach
            </select>
        </div>
        <div class="form-group" style="margin:0">
            <label>العميل (اختياري)</label>
            <select name="customer_id" class="form-control">
                <option value="">— بدون عميل —</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}">{{ $customer->name }} — {{ $customer->email }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn">إطلاق الحدث</button>
    </form>
</div>

<div class="grid" style="grid-template-columns:1fr 1fr;">
    <div class="card">
        <h3 style="margin-top:0;">الطلبات التجريبية</h3>
        <table class="table">
            <thead><tr><th>الرقم</th><th>العميل</th><th>الإجمالي</th><th>الحالة</th></tr></thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr><td>{{ $order->order_number }}</td><td>{{ $order->customer_name }}</td><td>{{ $order->total }}</td><td>{{ $order->status }}</td></tr>
                @empty
                    <tr><td colspan="4">لا توجد طلبات تجريبية.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card">
        <h3 style="margin-top:0;">العملاء التجريبيون</h3>
        <table class="table">
            <thead><tr><th>الاسم</th><th>البريد</th><th>الهاتف</th></tr></thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr><td>{{ $customer->name }}</td><td>{{ $customer->email }}</td><td>{{ $customer->phone }}</td></tr>
                @empty
                    <tr><td colspan="3">لا يوجد عملاء تجريبيون.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
