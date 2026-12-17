<?php

declare(strict_types=1);

namespace App\Tests\Unit\Api;

use App\Api\LocalTime;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class LocalTimeTest extends TestCase
{
    private function time(string $now = '2026-12-17 23:30:00 UTC'): LocalTime
    {
        return new LocalTime(new MockClock(new DateTimeImmutable($now)), 'Europe/Berlin');
    }

    public function testTodayIsTheLocalDay(): void
    {
        // 23:30 UTC is already the next day in Berlin
        static::assertSame('2026-12-18 00:00', $this->time()->today()->format('Y-m-d H:i'));
    }

    public function testDayRangeHandlesDaylightSavingTime(): void
    {
        $time = $this->time();
        $day = $time->parseDate('2026-03-29');
        static::assertNotNull($day);
        [$start, $end] = $time->dayRange($day);

        static::assertSame('2026-03-28T23:00:00+00:00', $start->format(DATE_ATOM));
        // Spring forward: the day has 23 hours
        static::assertSame(23 * 3600, $end->getTimestamp() - $start->getTimestamp());
    }

    public function testParseDateRejectsInvalidInput(): void
    {
        static::assertNull($this->time()->parseDate('2026-13-01'));
        static::assertNull($this->time()->parseDate('heute'));
        static::assertSame(
            '2026-12-17T01:00:00+01:00',
            $this->time()->format(new DateTimeImmutable('2026-12-17 00:00 UTC')),
        );
    }
}
