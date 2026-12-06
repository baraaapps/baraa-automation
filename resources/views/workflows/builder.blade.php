@extends('layouts.app')

@section('title', 'المنشئ: '.$workflow->name)
@section('page-title', 'المنشئ المرئي — '.$workflow->name)

@section('content')
<p style="color:var(--muted); font-size:13px;">الإصدار الحالي: <strong id="version-label">{{ $workflow->version }}</strong> · كل حفظ ينشئ إصدارًا جديدًا. <a href="{{ route('workflows.show', $workflow) }}">رجوع لصفحة سير العمل</a></p>

<div id="save-msg"></div>
<form id="csrf-form" style="display:none;">@csrf</form>

<div class="grid" style="grid-template-columns: 220px 1fr 300px; align-items:start;">
    {{-- Palette --}}
    <div class="card">
        <h3 style="margin-top:0;">لوحة العناصر</h3>
        <div class="form-group">
            <label>المُشغِّل</label>
            <div id="trigger-palette" style="display:flex; flex-direction:column; gap:6px;"></div>
        </div>
        <div class="form-group">
            <label>الخطوات</label>
            <div id="node-palette" style="display:flex; flex-direction:column; gap:6px;"></div>
        </div>
        <p style="color:var(--muted); font-size:12px;">اضغط على عنصر لإضافته في نهاية القائمة، أو استخدم زر الإضافة داخل فروع الشرط/التكرار.</p>
    </div>

    {{-- Canvas --}}
    <div class="card">
        <h3 style="margin-top:0;">اللوحة</h3>
        <div id="trigger-card" style="margin-bottom:14px;"></div>
        <div id="canvas"></div>
    </div>

    {{-- Config + preview --}}
    <div>
        <div class="card" style="margin-bottom:18px;">
            <h3 style="margin-top:0;">إعدادات العنصر</h3>
            <div id="config-panel"><p style="color:var(--muted);">اختر عنصرًا من اللوحة لتعديل إعداداته.</p></div>
        </div>
        <div class="card">
            <h3 style="margin-top:0;">معاينة JSON</h3>
            <pre id="json-preview" dir="ltr" style="background:#f8fafc; padding:12px; border-radius:8px; overflow:auto; max-height:420px; font-size:12px;"></pre>
            <button type="button" class="btn" id="save-btn" style="width:100%;">حفظ التعريف (إصدار جديد)</button>
        </div>
    </div>
</div>

<script>
(function () {
    var definition = @json($workflow->definition ?? ['trigger' => ['type' => 'manual', 'config' => []], 'nodes' => []]);
    if (!definition.trigger) definition.trigger = {type: 'manual', config: []};
    if (!Array.isArray(definition.nodes)) definition.nodes = [];

    var selectedPath = null; // e.g. ['trigger'] or ['nodes', 0] or ['nodes', 0, 'true_nodes', 1]
    var counter = 100;

    var TRIGGER_TYPES = {
        webhook: 'ويبهوك',
        schedule: 'مجدول (Cron)',
        manual: 'يدوي',
        event: 'حدث داخلي'
    };

    var NODE_TYPES = {
        http: {label: 'طلب HTTP', app: 'HTTP', fields: [
            {key: 'method', type: 'select', label: 'الطريقة', options: ['GET', 'POST', 'PUT', 'PATCH', 'DELETE']},
            {key: 'url', type: 'text', label: 'الرابط', ph: 'https://example.com/hook'},
            {key: 'headers', type: 'json', label: 'الترويسات (JSON)', ph: '{"Content-Type": "application/json"}'},
            {key: 'body', type: 'textarea', label: 'الجسم', ph: '{"key": "@{{value}}"}'}
        ]},
        email: {label: 'إرسال بريد', app: 'Email', fields: [
            {key: 'to', type: 'text', label: 'إلى', ph: '@{{customer.email}}'},
            {key: 'subject', type: 'text', label: 'الموضوع', ph: 'طلب جديد #@{{order.id}}'},
            {key: 'body', type: 'textarea', label: 'نص الرسالة', ph: 'وصل طلب جديد بقيمة @{{order.total}}'}
        ]},
        transform: {label: 'تحويل بيانات', app: 'Transform', fields: [
            {key: 'mapping', type: 'json', label: 'الخريطة (JSON)', ph: '{"target": "@{{source.path}}"}'}
        ]},
        condition: {label: 'شرط', app: 'Condition', fields: [
            {key: 'field', type: 'text', label: 'الحقل', ph: 'order.total'},
            {key: 'operator', type: 'select', label: 'المقارنة', options: ['==', '!=', '>', '<', '>=', '<=', 'contains', 'empty', 'not_empty']},
            {key: 'value', type: 'text', label: 'القيمة', ph: '500'}
        ]},
        delay: {label: 'تأخير', app: 'Delay', fields: [
            {key: 'seconds', type: 'number', label: 'الثواني', ph: '3600'}
        ]},
        loop: {label: 'تكرار', app: 'Loop', fields: [
            {key: 'items', type: 'text', label: 'العناصر', ph: '@{{items}}'}
        ]},
        notify: {label: 'إشعار داخلي', app: 'Notify', fields: [
            {key: 'message', type: 'text', label: 'الرسالة', ph: 'تم استلام نموذج جديد'}
        ]},
        webhook_response: {label: 'رد الويبهوك', app: 'WebhookResponse', fields: [
            {key: 'body', type: 'textarea', label: 'الجسم', ph: '{"ok": true}'}
        ]}
    };

    var TRIGGER_FIELDS = {
        webhook: [],
        schedule: [
            {key: 'cron', type: 'text', label: 'تعبير Cron', ph: '0 9 * * *'},
            {key: 'timezone', type: 'text', label: 'المنطقة الزمنية', ph: 'Asia/Riyadh'}
        ],
        manual: [],
        event: [
            {key: 'event', type: 'text', label: 'اسم الحدث', ph: 'order.created'}
        ]
    };

    function esc(s) {
        return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function newNodeId() { return 'n' + (counter++) + '_' + Date.now().toString(36); }

    function defaultConfig(type) {
        var cfg = {};
        (NODE_TYPES[type].fields || []).forEach(function (f) {
            if (f.type === 'select') cfg[f.key] = f.options[0];
            else if (f.type === 'number') cfg[f.key] = 0;
            else if (f.type === 'json') cfg[f.key] = {};
            else cfg[f.key] = '';
        });
        return cfg;
    }

    function getByPath(path) {
        var cur = definition;
        for (var i = 0; i < path.length; i++) cur = cur[path[i]];
        return cur;
    }

    function listAt(path) { // path to an array (e.g. ['nodes'] or ['nodes',0,'true_nodes'])
        return getByPath(path);
    }

    function pathEquals(a, b) {
        return a && b && a.length === b.length && a.every(function (v, i) { return v === b[i]; });
    }

    function isSelected(path) { return pathEquals(selectedPath, path); }

    function renderPalette() {
        var tp = document.getElementById('trigger-palette');
        tp.innerHTML = Object.keys(TRIGGER_TYPES).map(function (t) {
            return '<button type="button" class="btn btn-secondary btn-sm" data-trigger="' + t + '"' + (definition.trigger.type === t ? ' style="border-color:var(--turquoise); font-weight:700;"' : '') + '>' + TRIGGER_TYPES[t] + '</button>';
        }).join('');
        tp.querySelectorAll('[data-trigger]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                definition.trigger = {type: btn.dataset.trigger, config: {}};
                (TRIGGER_FIELDS[btn.dataset.trigger] || []).forEach(function (f) {
                    definition.trigger.config[f.key] = f.type === 'number' ? 0 : '';
                });
                selectedPath = ['trigger'];
                renderAll();
            });
        });

        var np = document.getElementById('node-palette');
        np.innerHTML = Object.keys(NODE_TYPES).map(function (t) {
            return '<button type="button" class="btn btn-secondary btn-sm" data-node="' + t + '">+ ' + NODE_TYPES[t].label + '</button>';
        }).join('');
        np.querySelectorAll('[data-node]').forEach(function (btn) {
            btn.addEventListener('click', function () { addNode(['nodes'], btn.dataset.node); });
        });
    }

    function addNode(listPath, type) {
        var list = listAt(listPath);
        var node = {id: newNodeId(), type: type, app: NODE_TYPES[type].app, label: NODE_TYPES[type].label, config: defaultConfig(type)};
        if (type === 'condition') { node.true_nodes = []; node.false_nodes = []; }
        if (type === 'loop') { node.sub_nodes = []; }
        list.push(node);
        selectedPath = listPath.concat([list.length - 1]);
        renderAll();
    }

    function nodeCard(node, path) {
        var sel = isSelected(path);
        var html = '<div class="node-card" data-path=\'' + JSON.stringify(path) + '\' style="border:1px solid ' + (sel ? 'var(--turquoise)' : 'var(--border)') + '; border-radius:10px; padding:10px 12px; margin-bottom:8px; cursor:pointer; background:' + (sel ? '#f0fdfa' : '#fff') + ';">';
        html += '<div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">';
        html += '<div><strong>' + esc(node.label || node.type) + '</strong> <span class="badge badge-info">' + esc(node.type) + '</span></div>';
        html += '<div style="white-space:nowrap;">';
        html += '<button type="button" class="btn btn-secondary btn-sm" data-act="up" title="أعلى">↑</button> ';
        html += '<button type="button" class="btn btn-secondary btn-sm" data-act="down" title="أسفل">↓</button> ';
        html += '<button type="button" class="btn btn-danger btn-sm" data-act="remove" title="حذف">✕</button>';
        html += '</div></div>';

        if (node.type === 'condition') {
            html += branchHtml(node, path, 'true_nodes', 'عند تحقق الشرط (صحيح)');
            html += branchHtml(node, path, 'false_nodes', 'عند عدم تحقق الشرط (خطأ)');
        }
        if (node.type === 'loop') {
            html += branchHtml(node, path, 'sub_nodes', 'خطوات التكرار');
        }
        html += '</div>';
        return html;
    }

    function branchHtml(node, path, key, title) {
        var list = node[key] || [];
        var html = '<div style="margin-top:8px; padding-inline-start:10px; border-inline-start:2px dashed var(--border);">';
        html += '<div style="font-size:12px; color:var(--muted); font-weight:700; margin-bottom:6px;">' + title + ' (' + list.length + ')</div>';
        list.forEach(function (sub, i) {
            html += nodeCard(sub, path.concat([key, i]));
        });
        html += '<div style="display:flex; gap:6px; margin-top:4px;"><select class="form-control branch-add-select" data-list=\'' + JSON.stringify(path.concat([key])) + '\' style="padding:4px 8px; font-size:13px;">';
        Object.keys(NODE_TYPES).forEach(function (t) {
            html += '<option value="' + t + '">' + NODE_TYPES[t].label + '</option>';
        });
        html += '</select><button type="button" class="btn btn-secondary btn-sm branch-add-btn" data-list=\'' + JSON.stringify(path.concat([key])) + '\'>+ إضافة</button></div>';
        html += '</div>';
        return html;
    }

    function renderCanvas() {
        var tc = document.getElementById('trigger-card');
        var t = definition.trigger;
        tc.innerHTML = '<div class="node-card" data-path=\'["trigger"]\' style="border:1px solid ' + (isSelected(['trigger']) ? 'var(--turquoise)' : 'var(--border)') + '; border-radius:10px; padding:10px 12px; cursor:pointer; background:' + (isSelected(['trigger']) ? '#f0fdfa' : '#fff') + ';">'
            + '<strong>المُشغِّل: ' + esc(TRIGGER_TYPES[t.type] || t.type) + '</strong> <span class="badge badge-success">trigger</span>'
            + '<div style="font-size:12px; color:var(--muted); margin-top:4px;">' + esc(JSON.stringify(t.config || {})) + '</div></div>';

        var canvas = document.getElementById('canvas');
        if (!definition.nodes.length) {
            canvas.innerHTML = '<p style="color:var(--muted);">لا توجد خطوات بعد — أضف خطوة من لوحة العناصر.</p>';
        } else {
            canvas.innerHTML = definition.nodes.map(function (n, i) { return nodeCard(n, ['nodes', i]); }).join('');
        }

        bindCanvasEvents();
    }

    function bindCanvasEvents() {
        document.querySelectorAll('.node-card').forEach(function (card) {
            card.addEventListener('click', function (e) {
                if (e.target.closest('button') || e.target.closest('select')) return;
                e.stopPropagation();
                selectedPath = JSON.parse(card.dataset.path);
                renderAll();
            });
        });
        document.querySelectorAll('.node-card [data-act]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var card = btn.closest('.node-card');
                var path = JSON.parse(card.dataset.path);
                var act = btn.dataset.act;
                if (path.length === 1 && path[0] === 'trigger') return;
                var listPath = path.slice(0, -1);
                var idx = path[path.length - 1];
                var list = listAt(listPath);
                if (act === 'remove') {
                    list.splice(idx, 1);
                    selectedPath = null;
                } else if (act === 'up' && idx > 0) {
                    var tmp = list[idx - 1]; list[idx - 1] = list[idx]; list[idx] = tmp;
                    selectedPath = listPath.concat([idx - 1]);
                } else if (act === 'down' && idx < list.length - 1) {
                    var tmp2 = list[idx + 1]; list[idx + 1] = list[idx]; list[idx] = tmp2;
                    selectedPath = listPath.concat([idx + 1]);
                }
                renderAll();
            });
        });
        document.querySelectorAll('.branch-add-btn').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var listPath = JSON.parse(btn.dataset.list);
                var select = btn.parentElement.querySelector('.branch-add-select');
                addNode(listPath, select.value);
            });
        });
    }

    function fieldInput(f, value) {
        var v = value == null ? '' : value;
        if (f.type === 'select') {
            return '<select class="form-control cfg-field" data-key="' + f.key + '">' + f.options.map(function (o) {
                return '<option value="' + esc(o) + '"' + (String(v) === String(o) ? ' selected' : '') + '>' + esc(o) + '</option>';
            }).join('') + '</select>';
        }
        if (f.type === 'textarea' || f.type === 'json') {
            var text = f.type === 'json' ? JSON.stringify(v, null, 2) : String(v);
            return '<textarea class="form-control cfg-field" data-key="' + f.key + '" rows="4" dir="ltr">' + esc(text) + '</textarea>';
        }
        if (f.type === 'number') {
            return '<input type="number" class="form-control cfg-field" data-key="' + f.key + '" value="' + esc(v) + '">';
        }
        return '<input type="text" class="form-control cfg-field" data-key="' + f.key + '" value="' + esc(v) + '" placeholder="' + esc(f.ph || '') + '">';
    }

    function renderConfig() {
        var panel = document.getElementById('config-panel');
        if (!selectedPath) {
            panel.innerHTML = '<p style="color:var(--muted);">اختر عنصرًا من اللوحة لتعديل إعداداته.</p>';
            return;
        }
        var target = getByPath(selectedPath);
        if (!target) { panel.innerHTML = '<p>العنصر غير موجود.</p>'; return; }

        var html = '';
        if (selectedPath.length === 1 && selectedPath[0] === 'trigger') {
            html += '<p><strong>المُشغِّل:</strong> ' + esc(TRIGGER_TYPES[target.type] || target.type) + '</p>';
            (TRIGGER_FIELDS[target.type] || []).forEach(function (f) {
                html += '<div class="form-group"><label>' + f.label + '</label>' + fieldInput(f, (target.config || {})[f.key]) + '</div>';
            });
            if (!(TRIGGER_FIELDS[target.type] || []).length) {
                html += '<p style="color:var(--muted); font-size:13px;">لا توجد إعدادات لهذا النوع.</p>';
            }
        } else {
            var spec = NODE_TYPES[target.type];
            html += '<div class="form-group"><label>التسمية</label><input type="text" class="form-control" id="cfg-label" value="' + esc(target.label || '') + '"></div>';
            html += '<p><strong>النوع:</strong> ' + esc(target.type) + '</p>';
            (spec.fields || []).forEach(function (f) {
                html += '<div class="form-group"><label>' + f.label + '</label>' + fieldInput(f, (target.config || {})[f.key]) + '</div>';
            });
        }
        panel.innerHTML = html;

        var labelInput = document.getElementById('cfg-label');
        if (labelInput) {
            labelInput.addEventListener('input', function () {
                target.label = labelInput.value;
                renderPreview();
                renderCanvas();
            });
        }
        panel.querySelectorAll('.cfg-field').forEach(function (input) {
            input.addEventListener('input', function () {
                var key = input.dataset.key;
                var val = input.value;
                var isTrigger = selectedPath.length === 1 && selectedPath[0] === 'trigger';
                var cfg = isTrigger ? target.config : (target.config = target.config || {});
                var fieldSpec = null;
                if (isTrigger) {
                    (TRIGGER_FIELDS[target.type] || []).forEach(function (f) { if (f.key === key) fieldSpec = f; });
                } else {
                    (NODE_TYPES[target.type].fields || []).forEach(function (f) { if (f.key === key) fieldSpec = f; });
                }
                if (fieldSpec && fieldSpec.type === 'number') {
                    cfg[key] = val === '' ? 0 : Number(val);
                } else if (fieldSpec && fieldSpec.type === 'json') {
                    try { cfg[key] = JSON.parse(val || '{}'); } catch (e) { cfg[key] = val; }
                } else {
                    cfg[key] = val;
                }
                renderPreview();
            });
        });
    }

    function renderPreview() {
        document.getElementById('json-preview').textContent = JSON.stringify(definition, null, 2);
    }

    function renderAll() {
        renderPalette();
        renderCanvas();
        renderConfig();
        renderPreview();
    }

    document.getElementById('save-btn').addEventListener('click', function () {
        var token = document.querySelector('#csrf-form input[name="_token"]').value;
        var msg = document.getElementById('save-msg');
        fetch(@json(route('workflows.definition.update', $workflow)), {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({definition: definition})
        })
        .then(function (r) { return r.json().then(function (d) { return {status: r.status, body: d}; }); })
        .then(function (res) {
            if (res.status === 200 && res.body.ok) {
                document.getElementById('version-label').textContent = res.body.version;
                msg.innerHTML = '<div class="alert alert-success">تم الحفظ — الإصدار الجديد ' + res.body.version + '.</div>';
            } else {
                var errs = res.body.errors ? Object.values(res.body.errors).flat().join(' ') : (res.body.message || 'خطأ غير معروف');
                msg.innerHTML = '<div class="alert alert-error">فشل الحفظ: ' + esc(errs) + '</div>';
            }
        })
        .catch(function (e) {
            msg.innerHTML = '<div class="alert alert-error">فشل الحفظ: ' + esc(e.message) + '</div>';
        });
    });

    renderAll();
})();
</script>
@endsection
