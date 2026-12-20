<?php

declare(strict_types=1);

namespace App\Tests\Unit\Place;

use App\Place\RefreshBudget;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;

final class RefreshBudgetTest extends TestCase
{
    public function testAllowsTheConfiguredRefreshesPerHourAndStartsOverAfterTheHour(): void
    {
        $clock = new MockClock('2026-12-17 11:00:00 UTC');
        $budget = new RefreshBudget(new ArrayAdapter(), $clock, 2);

        static::assertTrue($budget->hasRemaining());
        static::assertTrue($budget->take());
        static::assertTrue($budget->take());
        static::assertFalse($budget->hasRemaining());
        static::assertFalse($budget->take());

        $clock->modify('+59 minutes');
        static::assertFalse($budget->take());

        $clock->modify('+1 minute');
        static::assertTrue($budget->hasRemaining());
        static::assertTrue($budget->take());
    }

    public function testUnreadableCacheEntryStartsANewWindow(): void
    {
        $cache = new ArrayAdapter();
        $cache->save($cache->getItem('singoldstrom.place.refresh_budget')->set('kaputt'));
        $budget = new RefreshBudget($cache, new MockClock('2026-12-17 11:00:00 UTC'), 1);

        static::assertTrue($budget->take());
        static::assertFalse($budget->take());
    }
}
