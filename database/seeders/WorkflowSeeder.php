<?php

namespace Database\Seeders;

use App\Models\Trigger;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowVersion;
use Illuminate\Database\Seeder;

class WorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@baraaapps.com')->first()
            ?? User::where('role', 'admin')->first()
            ?? User::first();

        if (! $admin) {
            return;
        }

        $workflows = [
            [
                'name' => 'إشعار طلب جديد',
                'slug' => 'new-order-notify',
                'description' => 'إرسال بريد وإشعار داخلي عند إنشاء طلب جديد.',
                'status' => 'active',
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
                        [
                            'id' => 'n2', 'type' => 'notify', 'app' => 'Notify', 'label' => 'إشعار داخلي',
                            'config' => ['message' => 'طلب جديد #{{order.id}} بقيمة {{order.total}} ر.س.'],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'التقرير اليومي للمبيعات',
                'slug' => 'daily-sales-report',
                'description' => 'تقرير مبيعات يومي مجدول يُرسل بالبريد كل صباح.',
                'status' => 'active',
                'definition' => [
                    'trigger' => ['type' => 'schedule', 'config' => ['cron' => '0 8 * * *', 'timezone' => 'Asia/Riyadh']],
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
                'name' => 'مزامنة العملاء',
                'slug' => 'customer-sync',
                'description' => 'استقبال بيانات العملاء عبر ويبهوك ومزامنتها مع نظام خارجي.',
                'status' => 'paused',
                'definition' => [
                    'trigger' => ['type' => 'webhook', 'config' => []],
                    'nodes' => [
                        [
                            'id' => 'n1', 'type' => 'transform', 'app' => 'Transform', 'label' => 'تحويل بيانات العميل',
                            'config' => ['mapping' => ['customer_id' => '{{payload.id}}', 'name' => '{{payload.name}}']],
                        ],
                        [
                            'id' => 'n2', 'type' => 'http', 'app' => 'HTTP', 'label' => 'إرسال إلى النظام الخارجي',
                            'config' => [
                                'method' => 'POST',
                                'url' => 'https://example.com/customers/sync',
                                'headers' => ['Content-Type' => 'application/json'],
                                'body' => '{{transformed}}',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'مسودة تجريبية',
                'slug' => 'draft-playground',
                'description' => 'مسودة للتجربة: تأخير ثم إشعار داخلي.',
                'status' => 'draft',
                'definition' => [
                    'trigger' => ['type' => 'manual', 'config' => []],
                    'nodes' => [
                        [
                            'id' => 'n1', 'type' => 'delay', 'app' => 'Delay', 'label' => 'انتظار 60 ثانية',
                            'config' => ['seconds' => 60],
                        ],
                        [
                            'id' => 'n2', 'type' => 'notify', 'app' => 'Notify', 'label' => 'إشعار تجريبي',
                            'config' => ['message' => 'انتهى التأخير التجريبي.'],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'إعادة إرسال فاشلة',
                'slug' => 'failing-forwarder',
                'description' => 'سير عمل مصمم ليفشل: يرسل إلى عنوان غير صالح لاختبار معالجة الأخطاء.',
                'status' => 'active',
                'definition' => [
                    'trigger' => ['type' => 'webhook', 'config' => []],
                    'nodes' => [
                        [
                            'id' => 'n1', 'type' => 'http', 'app' => 'HTTP', 'label' => 'إعادة الإرسال إلى عنوان فاشل',
                            'config' => [
                                'method' => 'POST',
                                'url' => 'https://invalid.local/hook',
                                'headers' => ['Content-Type' => 'application/json'],
                                'body' => '{{payload}}',
                            ],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($workflows as $data) {
            $definition = $data['definition'];

            $workflow = Workflow::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'user_id' => $admin->id,
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'status' => $data['status'],
                    'definition' => $definition,
                    'version' => 1,
                ],
            );

            WorkflowVersion::updateOrCreate(
                ['workflow_id' => $workflow->id, 'version' => 1],
                ['definition' => $definition, 'created_by' => $admin->id],
            );

            $triggerDef = $definition['trigger'];
            $workflow->triggers()->delete();
            Trigger::create([
                'workflow_id' => $workflow->id,
                'type' => $triggerDef['type'],
                'config' => $triggerDef['config'] ?? [],
                'webhook_key' => $triggerDef['type'] === 'webhook'
                    ? 'wh_'.bin2hex(random_bytes(16))
                    : null,
            ]);
        }
    }
}
