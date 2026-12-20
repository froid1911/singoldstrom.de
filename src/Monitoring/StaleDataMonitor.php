<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Place\PlaceResolver;

/**
 * Explicit monitoring job for stale dashboard data. It runs from cron instead of as a side effect of a public GET.
 */
final readonly class StaleDataMonitor
{
    public function __construct(
        private DataHealth $health,
        private AdminNotifier $notifier,
        private PlaceResolver $places,
    ) {}

    public function checkDefaultPlace(): void
    {
        $this->notifier->notifyStale($this->health->problems($this->places->defaultPlace()));
    }
}
