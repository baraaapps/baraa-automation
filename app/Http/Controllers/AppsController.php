<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class AppsController extends Controller
{
    /**
     * Static registry of the 7 built-in apps. No database table: the engine
     * worker owns execution; this is the catalogue shown at /apps.
     * icon: inline SVG (letter badge) — never emoji.
     */
    public static function registry(): array
    {
        return [
            [
                'key' => 'webhook',
                'name' => 'Webhook',
                'name_ar' => 'ويبهوك',
                'description' => 'محفّز — استقبال ويبهوك بمفتاح سري والتحقق من توقيعه قبل تشغيل سير العمل.',
                'type' => 'trigger',
                'type_label' => 'محفّز',
                'icon' => self::icon('W', '#0a2540'),
                'actions' => ['استقبال حدث ويبهوك', 'التحقق من توقيع HMAC'],
                'is_demo' => false,
            ],
            [
                'key' => 'schedule',
                'name' => 'Schedule',
                'name_ar' => 'مجدول',
                'description' => 'محفّز — تشغيل مجدول Cron (كل دقيقة، كل ساعة، يومياً، أو تعبير Cron مخصص).',
                'type' => 'trigger',
                'type_label' => 'محفّز',
                'icon' => self::icon('S', '#0d9488'),
                'actions' => ['تشغيل دوري', 'تشغيل مرة واحدة في وقت محدد'],
                'is_demo' => false,
            ],
            [
                'key' => 'http',
                'name' => 'HTTP',
                'name_ar' => 'طلب HTTP',
                'description' => 'أكشن — طلب HTTP لأي خدمة خارجية (GET/POST/PUT/DELETE) مع ترويسات وجسم JSON.',
                'type' => 'action',
                'type_label' => 'أكشن',
                'icon' => self::icon('H', '#1d4ed8'),
                'actions' => ['GET', 'POST', 'PUT', 'DELETE'],
                'is_demo' => false,
            ],
            [
                'key' => 'email',
                'name' => 'Email',
                'name_ar' => 'بريد إلكتروني',
                'description' => 'أكشن — إرسال بريد إلكتروني (في النسخة التجريبية يُسجَّل عبر log driver ولا يُرسَل فعلياً).',
                'type' => 'action',
                'type_label' => 'أكشن',
                'icon' => self::icon('M', '#b45309'),
                'actions' => ['إرسال بريد', 'إرسال بريد بقالب'],
                'is_demo' => false,
            ],
            [
                'key' => 'transform',
                'name' => 'Data Transform',
                'name_ar' => 'تحويل بيانات',
                'description' => 'أكشن — تحويل بيانات بين الخطوات: إعادة تسمية حقول، دمج، تصفية، وحسابات بسيطة.',
                'type' => 'action',
                'type_label' => 'أكشن',
                'icon' => self::icon('T', '#6d28d9'),
                'actions' => ['تعيين حقول', 'تصفية', 'دمج كائنات'],
                'is_demo' => false,
            ],
            [
                'key' => 'demo-store',
                'name' => 'Demo Store',
                'name_ar' => 'متجر تجريبي',
                'description' => 'محلي/تجريبي — أحداث الطلبات والعملاء من متجر سعودي وهمي لاختبار سير العمل دون خدمة خارجية.',
                'type' => 'trigger',
                'type_label' => 'محفّز',
                'icon' => self::icon('D', '#16a34a'),
                'actions' => ['طلب جديد', 'تحديث حالة طلب', 'عميل جديد'],
                'is_demo' => true,
            ],
            [
                'key' => 'demo-crm',
                'name' => 'Demo CRM',
                'name_ar' => 'إدارة علاقات تجريبية',
                'description' => 'محلي/تجريبي — جهات اتصال وهمية: إنشاء وتحديث جهات الاتصال لاختبار سير العمل.',
                'type' => 'action',
                'type_label' => 'أكشن',
                'icon' => self::icon('C', '#db2777'),
                'actions' => ['إنشاء جهة اتصال', 'تحديث جهة اتصال', 'بحث عن جهة اتصال'],
                'is_demo' => true,
            ],
        ];
    }

    private static function icon(string $letter, string $color): string
    {
        return '<svg width="44" height="44" viewBox="0 0 44 44" role="img" aria-hidden="true">'
            .'<circle cx="22" cy="22" r="21" fill="'.$color.'"/>'
            .'<text x="22" y="29" text-anchor="middle" font-size="20" font-weight="700" fill="#ffffff" font-family="sans-serif">'.$letter.'</text>'
            .'</svg>';
    }

    public function index(): View
    {
        return view('apps.index', ['apps' => self::registry()]);
    }
}
