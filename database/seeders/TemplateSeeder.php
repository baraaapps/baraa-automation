<?php

namespace Database\Seeders;

use App\Models\Template;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'طلب جديد ← إشعار بريدي',
                'description' => 'عند إنشاء طلب جديد، أرسل إشعارًا بريديًا بتفاصيل الطلب.',
                'category' => 'الطلبات',
                'definition' => [
                    'trigger' => ['type' => 'event', 'config' => ['event' => 'order.created']],
                    'nodes' => [
                        [
                            'id' => 'n1', 'type' => 'email', 'app' => 'Email', 'label' => 'إرسال بريد بالطلب الجديد',
                            'config' => [
                                'to' => '{{customer.email}}',
                                'subject' => 'طلب جديد #{{order.id}}',
                                'body' => 'وصل طلب جديد بقيمة {{order.total}} ر.س من {{customer.name}}.',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'ويبهوك ← تحويل ← إعادة إرسال HTTP',
                'description' => 'استقبل ويبهوك، حوّل بياناته، ثم أعد إرسالها إلى نظام خارجي عبر HTTP.',
                'category' => 'التكاملات',
                'definition' => [
                    'trigger' => ['type' => 'webhook', 'config' => []],
                    'nodes' => [
                        [
                            'id' => 'n1', 'type' => 'transform', 'app' => 'Transform', 'label' => 'تحويل البيانات',
                            'config' => ['mapping' => ['order_id' => '{{payload.id}}', 'total' => '{{payload.total}}']],
                        ],
                        [
                            'id' => 'n2', 'type' => 'http', 'app' => 'HTTP', 'label' => 'إعادة الإرسال',
                            'config' => [
                                'method' => 'POST',
                                'url' => 'https://example.com/hook',
                                'headers' => ['Content-Type' => 'application/json'],
                                'body' => '{{transformed}}',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'تقرير يومي مجدول بالبريد',
                'description' => 'كل يوم في التاسعة صباحًا، جهّز ملخص المبيعات وأرسله بالبريد.',
                'category' => 'التقارير',
                'definition' => [
                    'trigger' => ['type' => 'schedule', 'config' => ['cron' => '0 9 * * *', 'timezone' => 'Asia/Riyadh']],
                    'nodes' => [
                        [
                            'id' => 'n1', 'type' => 'transform', 'app' => 'Transform', 'label' => 'تجهيز ملخص المبيعات',
                            'config' => ['mapping' => ['date' => '{{today}}', 'total_sales' => '{{sales.total}}']],
                        ],
                        [
                            'id' => 'n2', 'type' => 'email', 'app' => 'Email', 'label' => 'إرسال التقرير اليومي',
                            'config' => [
                                'to' => '{{settings.report_email}}',
                                'subject' => 'التقرير اليومي للمبيعات — {{today}}',
                                'body' => 'إجمالي مبيعات اليوم: {{sales.total}} ر.س.',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'نموذج ← سجل داخلي',
                'description' => 'استقبل إرسال نموذج عبر ويبهوك، حوّل حقوله، وسجّل إشعارًا داخليًا.',
                'category' => 'النماذج',
                'definition' => [
                    'trigger' => ['type' => 'webhook', 'config' => []],
                    'nodes' => [
                        [
                            'id' => 'n1', 'type' => 'transform', 'app' => 'Transform', 'label' => 'تحويل حقول النموذج',
                            'config' => ['mapping' => ['name' => '{{payload.name}}', 'phone' => '{{payload.phone}}']],
                        ],
                        [
                            'id' => 'n2', 'type' => 'notify', 'app' => 'Notify', 'label' => 'تسجيل الإشعار',
                            'config' => ['message' => 'تم استلام نموذج جديد من {{payload.name}}.'],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'طلب ← تأخير ← بريد متابعة',
                'description' => 'بعد ساعة من إنشاء الطلب، إذا كانت قيمته أكبر من 500 أرسل بريد متابعة للعميل.',
                'category' => 'المتابعة',
                'definition' => [
                    'trigger' => ['type' => 'event', 'config' => ['event' => 'order.created']],
                    'nodes' => [
                        [
                            'id' => 'n1', 'type' => 'delay', 'app' => 'Delay', 'label' => 'انتظار ساعة',
                            'config' => ['seconds' => 3600],
                        ],
                        [
                            'id' => 'n2', 'type' => 'condition', 'app' => 'Condition', 'label' => 'قيمة الطلب أكبر من 500؟',
                            'config' => ['field' => 'order.total', 'operator' => '>', 'value' => '500'],
                            'true_nodes' => [
                                [
                                    'id' => 'n2a', 'type' => 'email', 'app' => 'Email', 'label' => 'بريد المتابعة',
                                    'config' => [
                                        'to' => '{{customer.email}}',
                                        'subject' => 'شكرًا لطلبك #{{order.id}}',
                                        'body' => 'طلبك بقيمة {{order.total}} ر.س قيد التجهيز، سنوافيك بآخر المستجدات.',
                                    ],
                                ],
                            ],
                            'false_nodes' => [],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'تنبيه عند فشل تشغيل',
                'description' => 'عند فشل أي تشغيل، أرسل بريد تنبيه وسجّل إشعارًا داخليًا لفريق الدعم.',
                'category' => 'المراقبة',
                'definition' => [
                    'trigger' => ['type' => 'event', 'config' => ['event' => 'run.failed']],
                    'nodes' => [
                        [
                            'id' => 'n1', 'type' => 'email', 'app' => 'Email', 'label' => 'بريد تنبيه بالفشل',
                            'config' => [
                                'to' => '{{settings.alert_email}}',
                                'subject' => 'فشل تشغيل سير العمل {{workflow.name}}',
                                'body' => 'فشل التشغيل #{{run.id}} في سير العمل {{workflow.name}}: {{run.error}}',
                            ],
                        ],
                        [
                            'id' => 'n2', 'type' => 'notify', 'app' => 'Notify', 'label' => 'إشعار داخلي بالفشل',
                            'config' => ['message' => 'فشل تشغيل في سير العمل {{workflow.name}} (تشغيل #{{run.id}}).'],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($templates as $template) {
            Template::updateOrCreate(['name' => $template['name']], $template);
        }
    }
}
