# براعة أتمتة — Baraa Automation

**محرك أتمتة سير عمل مرئي على طريقة Zapier — عربي أولاً، Laravel 13، بدون أي API خارجي.**

**A self-hosted Zapier-style visual workflow automation engine — Arabic-first, Laravel 13, no external APIs.**

---

## ما هو براعة أتمتة؟ | What is it?

منصة أتمتة مستضافة ذاتياً: يبني المستخدم سير عمل بصرياً (مُشغِّل ← خطوات)، ويشغّله المحرك، ويُسجَّل كل تشغيل خطوة بخطوة. جميع الموصلات محلية/تجريبية — طلبات HTTP تذهب إلى روابط يحددها المستخدم، والبريد يستخدم Laravel Mail (سائق `log` افتراضياً)، وتطبيقات تجريبية مدمجة تحاكي أحداث المتجر/CRM ببيانات محلية.

A self-hosted Zapier-style engine: the user builds workflows visually (trigger → steps), the engine runs them, and every run is logged step by step. **No external APIs**: all connectors are local/mock — HTTP calls go to user-configured URLs, email uses Laravel mail (log driver by default), and built-in demo apps simulate store/CRM events with local data.

## المزايا | Features (v1.0.0)

- **سير العمل (Workflows CRUD)** — اسم، وصف، حالة (نشط/متوقف/مسودة)، إصدارات (كل حفظ ينشئ نسخة؛ التشغيلات تسجل رقم النسخة التي عملت)، نسخ، تصدير/استيراد JSON.
- **الباني المرئي (Visual builder)** — لوحة عقد (عقدة مُشغِّل + عقد إجراءات + فروع شرط/تأخير) مع لوحة إعدادات لكل عقدة ومعاينة JSON حية لتعريف سير العمل.
- **المُشغِّلات (Triggers)** — ويبهوك (رابط فريد + مفتاح سري)، مجدول (تعبير cron + منطقة زمنية Asia/Riyadh)، يدوي (زر «تشغيل الآن» + API)، حدث داخلي (أحداث متجر تجريبي: `order.created`، `customer.created`).
- **الإجراءات (Actions)** — طلب HTTP (مع قوالب `{{variable}}`)، إرسال بريد، تحويل بيانات، شرط (if/else)، تأخير، حلقة على عناصر، سجل/إشعار، استجابة ويبهوك.
- **محرك التنفيذ (Execution engine)** — تشغيلات مبنية على قوائم انتظار، سجلات لكل خطوة (مدخلات، مخرجات، مدة، حالة)، إعادة محاولة (3 محاولات)، مهلة لكل خطوة، حالة تشغيل (نجاح/جزئي/فشل).
- **سجل التشغيلات ولوحة التحكم** — مؤشرات (سير العمل، تشغيلات اليوم، نسبة النجاح، متوسط المدة)، جدول تشغيلات مع فلاتر، رسوم بيانية.
- **القوالب (Templates)** — 6 قوالب جاهزة على الأقل (طلب جديد ← إشعار بريد، ويبهوك ← تحويل ← إعادة توجيه HTTP، تقرير يومي مجدول، ...).
- **سجل التطبيقات (Apps registry)** — ويبهوك، مجدول، HTTP، بريد، تحويل بيانات، متجر تجريبي، CRM تجريبي — كلها محلية/تجريبية.
- **الفرق والأدوار (Teams & roles)** — مدير (كل شيء)، محرر (بناء + تشغيل)، مشاهد (قراءة فقط). رموز API لتشغيل سير العمل عبر API.
- **الإعدادات (Settings)** — إعدادات إعادة المحاولة/المهلة الافتراضية، حد التزامن، الاحتفاظ بسجلات التشغيل، تدوير سر الويبهوك.

## التقنية | Stack

- Laravel **13.45.0** · PHP 8.3 · SQLite (افتراضياً) · Blade + CSS محلي (بدون CDN، بدون خطوط خارجية)
- عربي RTL أولاً، هوية براعة (كحلي `#0a2540` + تركوازي `#14b8a6`)
- مصادقة جلسات يدوية (بدون حزم)، أدوار يدوية (بدون Spatie)

## التشغيل | How to run

```bash
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php -S 127.0.0.1:8007 -t public
```

ثم افتح: http://127.0.0.1:8007

### الاختبارات | Tests

```bash
php vendor/bin/phpunit
```

## حسابات تجريبية | Demo logins

| الدور | البريد الإلكتروني | كلمة المرور |
|---|---|---|
| مدير (admin) | admin@baraaapps.com | admin123 |
| محرر (editor) | editor@baraaapps.com | editor123 |
| مشاهد (viewer) | viewer@baraaapps.com | viewer123 |

## بنية قاعدة البيانات | Data model

`users` · `roles` · `workflows` · `workflow_versions` · `triggers` · `runs` · `run_steps` · `templates` · `api_tokens` · `notifications` · `demo_orders` · `demo_customers` · `settings`

## الأداء — مثال تخزين مؤقت

الإعدادات كلها تُقرأ مرة واحدة وتُحفظ في الكاش
(`Setting::allCached`)، وأي حفظ أو حذف يلغيه فورًا فلا تُقرأ
قيمة قديمة. انسخ النمط نفسه لأي بيانات تتغير نادرًا وتُطلب كثيرًا.

الأسرار لا تدخل الكاش أبدًا وتُقرأ من قاعدة البيانات مباشرة.

## الرخصة | License

MIT — Copyright (c) 2026 Baraa (baraaapps). See [LICENSE](LICENSE).
