<?php

namespace Tests\Unit;

use App\Services\CronParser;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ScheduleNextRunTest extends TestCase
{
    protected CronParser $parser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->parser = new CronParser;
    }

    public function test_daily_at_nine_am_riyadh(): void
    {
        $from = new DateTimeImmutable('2026-12-06 07:30:00', new DateTimeZone('Asia/Riyadh'));

        $next = $this->parser->nextRun('0 9 * * *', 'Asia/Riyadh', $from);

        $this->assertSame('2026-12-06 09:00', $next->format('Y-m-d H:i'));
        $this->assertSame('Asia/Riyadh', $next->getTimezone()->getName());
    }

    public function test_daily_at_nine_am_rolls_to_next_day_when_passed(): void
    {
        $from = new DateTimeImmutable('2026-12-06 10:00:00', new DateTimeZone('Asia/Riyadh'));

        $next = $this->parser->nextRun('0 9 * * *', 'Asia/Riyadh', $from);

        $this->assertSame('2026-12-07 09:00', $next->format('Y-m-d H:i'));
    }

    public function test_every_fifteen_minutes_steps(): void
    {
        $from = new DateTimeImmutable('2026-12-06 10:07:00', new DateTimeZone('Asia/Riyadh'));

        $next = $this->parser->nextRun('*/15 * * * *', 'Asia/Riyadh', $from);

        $this->assertSame('2026-12-06 10:15', $next->format('Y-m-d H:i'));
    }

    public function test_lists_ranges_and_day_of_week(): void
    {
        $from = new DateTimeImmutable('2026-12-06 00:00:00', new DateTimeZone('Asia/Riyadh')); // Sunday

        // Mondays and Fridays at 08:30
        $next = $this->parser->nextRun('30 8 * * 1,5', 'Asia/Riyadh', $from);
        $this->assertSame('2026-12-07 08:30', $next->format('Y-m-d H:i')); // Monday

        // Weekday range 9-17
        $next = $this->parser->nextRun('0 9-17 * * *', 'Asia/Riyadh', $from);
        $this->assertSame('2026-12-06 09:00', $next->format('Y-m-d H:i'));
    }

    public function test_invalid_cron_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->parser->nextRun('not a cron', 'Asia/Riyadh');
    }

    public function test_out_of_range_field_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->parser->nextRun('0 25 * * *', 'Asia/Riyadh');
    }
}
