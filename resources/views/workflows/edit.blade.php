@extends('layouts.app')

@section('title', 'تعديل: '.$workflow->name)
@section('page-title', 'تعديل سير العمل')

@section('content')
<div class="card">
    <p style="color:var(--muted); font-size:13px;">كل حفظ ينشئ إصدارًا جديدًا (الإصدار الحالي {{ $workflow->version }} ← سيصبح {{ $workflow->version + 1 }}).</p>
    <form method="POST" action="{{ route('workflows.update', $workflow) }}">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="name">الاسم *</label>
            <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $workflow->name) }}" required>
        </div>

        <div class="form-group">
            <label for="description">الوصف</label>
            <textarea id="description" name="description" class="form-control" rows="3">{{ old('description', $workflow->description) }}</textarea>
        </div>

        <div class="form-group">
            <label for="status">الحالة</label>
            <select id="status" name="status" class="form-control">
                <option value="draft" {{ old('status', $workflow->status) === 'draft' ? 'selected' : '' }}>مسودة</option>
                <option value="active" {{ old('status', $workflow->status) === 'active' ? 'selected' : '' }}>نشط</option>
                <option value="paused" {{ old('status', $workflow->status) === 'paused' ? 'selected' : '' }}>متوقف مؤقتًا</option>
            </select>
        </div>

        <div class="form-group">
            <label for="definition">التعريف (JSON)</label>
            <textarea id="definition" name="definition" class="form-control" rows="14" dir="ltr">{{ old('definition', json_encode($workflow->definition, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) }}</textarea>
            <small style="color:var(--muted);">يُفضَّل تعديل الخطوات من <a href="{{ route('workflows.builder', $workflow) }}">المنشئ المرئي</a>.</small>
        </div>

        <div style="display:flex; gap:10px;">
            <button type="submit" class="btn">حفظ كإصدار جديد</button>
            <a href="{{ route('workflows.show', $workflow) }}" class="btn btn-secondary">إلغاء</a>
        </div>
    </form>
</div>
@endsection
