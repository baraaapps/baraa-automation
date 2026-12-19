<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** مثال التخزين المؤقت في القالب: الإعدادات من الكاش، وإلغاء فوري عند الحفظ. */
class PerformanceExamplesTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_are_cached_and_invalidated_on_save(): void
    {
        Setting::set('site.name', 'براعة');
        $this->assertSame('براعة', Setting::get('site.name'));

        DB::flushQueryLog();
        DB::enableQueryLog();
        Setting::get('site.name');
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertSame(0, $queries, 'second Setting::get must come from cache');

        Setting::set('site.name', 'اسم جديد');
        $this->assertSame('اسم جديد', Setting::get('site.name'));
    }

    public function test_secrets_are_never_cached(): void
    {
        Setting::set('automation.webhook_secret', 's3cret');
        Setting::get('site.name', 'x'); // warm the cache
        $this->assertArrayNotHasKey('automation.webhook_secret', Setting::allCached());
        $this->assertSame('s3cret', Setting::get('automation.webhook_secret'));
    }
}
