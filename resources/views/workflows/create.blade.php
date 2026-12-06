@extends('layouts.app')

@section('title', 'سير عمل جديد')
@section('page-title', 'سير عمل جديد')

@section('content')
<div class="card">
    <form method="POST" action="{{ route('workflows.store') }}">
        @csrf

        <div class="form-group">
            <label for="name">الاسم *</label>
            <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" required placeholder="مثال: إشعار طلب جديد">
        </div>

        <div class="form-group">
            <label for="description">الوصف</label>
            <textarea id="description" name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
        </div>

        <div class="form-group">
            <label for="trigger_type">نوع المُشغِّل</label>
            <select id="trigger_type" name="trigger_type" class="form-control">
                <option value="manual" {{ old('trigger_type') === 'manual' ? 'selected' : '' }}>يدوي</option>
                <option value="webhook" {{ old('trigger_type') === 'webhook' ? 'selected' : '' }}>ويبهوك</option>
                <option value="schedule" {{ old('trigger_type') === 'schedule' ? 'selected' : '' }}>مجدول (Cron)</option>
                <option value="event" {{ old('trigger_type') === 'event' ? 'selected' : '' }}>حدث داخلي</option>
            </select>
        </div>

        <div class="form-group">
            <label for="trigger_config">إعدادات المُشغِّل (JSON)</label>
            <textarea id="trigger_config" name="trigger_config" class="form-control" rows="3" dir="ltr" placeholder='{"cron": "0 9 * * *", "timezone": "Asia/Riyadh"}'>{{ old('trigger_config') }}</textarea>
            <small style="color:var(--muted);">للمجدول: {"cron": "0 9 * * *", "timezone": "Asia/Riyadh"} — للحدث: {"event": "order.created"} — للويبهوك واليدوي: اتركه فارغًا.</small>
        </div>

        <div class="form-group">
            <label for="definition">التعريف الكامل (JSON — اختياري)</label>
            <textarea id="definition" name="definition" class="form-control" rows="6" dir="ltr" placeholder='{"trigger": {"type": "manual", "config": {}}, "nodes": []}'>{{ old('definition') }}</textarea>
            <small style="color:var(--muted);">إن تركته فارغًا يُنشأ سير العمل بمُشغِّل يدوي وبدون خطوات، ويمكنك إضافة الخطوات من المنشئ المرئي.</small>
        </div>

        <div style="display:flex; gap:10px;">
            <button type="submit" class="btn">إنشاء سير العمل</button>
            <a href="{{ route('workflows.index') }}" class="btn btn-secondary">إلغاء</a>
        </div>
    </form>
</div>
@endsection
