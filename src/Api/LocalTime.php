<?php

declare(strict_types=1);

namespace App\Api;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Local calendar days (Europe/Berlin) on top of the UTC storage.
 */
final readonly class LocalTime
{
    public DateTimeZone $zone;

    public function __construct(
        private ClockInterface $clock,
        #[Autowire('%app.timezone%')]
        string $timezone,
    ) {
        $this->zone = new DateTimeZone($timezone);
    }

    public function now(): DateTimeImmutable
    {
        return $this->clock->now()->setTimezone($this->zone);
    }

    public function today(): DateTimeImmutable
    {
        return $this->now()->setTime(0, 0);
    }

    public function parseDate(string $date): ?DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $this->zone);

        return false !== $parsed && $parsed->format('Y-m-d') === $date ? $parsed : null;
    }

    /**
     * @return array{DateTimeImmutable, DateTimeImmutable} start (inclusive) and end (exclusive) in UTC
     */
    public function dayRange(DateTimeImmutable $localDay): array
    {
        $utc = new DateTimeZone('UTC');
        $start = $localDay->setTimezone($this->zone)->setTime(0, 0);

        return [$start->setTimezone($utc), $start->modify('+1 day')->setTimezone($utc)];
    }

    public function format(DateTimeImmutable $time): string
    {
        return $time->setTimezone($this->zone)->format(DATE_ATOM);
    }
}
