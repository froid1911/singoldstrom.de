<?php

declare(strict_types=1);

namespace App\Consumption;

use DateTimeImmutable;

/**
 * Maps a local calendar day to the BDEW day type. Sundays and public holidays of the place's Bundesland count as
 * FT; Saturdays and 24.12./31.12. (unless Sunday) as SA. Passing null uses only nationwide holidays.
 */
final class DayTypeResolver
{
    /** @var array<string, array<string, true>> state/year => set of Y-m-d */
    private array $holidays = [];

    public function __construct(
        private readonly HolidayCalendar $calendar = new HolidayCalendar(),
    ) {}

    public function resolve(
        DateTimeImmutable $localDate,
        ?string $state = 'Bayern',
        bool $bavarianAssumption = true,
    ): DayType {
        $day = $localDate->format('Y-m-d');
        $key = ($state ?? '') . '/' . $localDate->format('Y') . '/' . ($bavarianAssumption ? '1' : '0');
        $this->holidays[$key] ??= $this->calendar->holidaysForYear(
            (int) $localDate->format('Y'),
            $state,
            $bavarianAssumption,
        );
        if ('7' === $localDate->format('N') || array_key_exists($day, $this->holidays[$key])) {
            return DayType::Holiday;
        }
        if ('6' === $localDate->format('N') || in_array($localDate->format('m-d'), ['12-24', '12-31'], true)) {
            return DayType::Saturday;
        }

        return DayType::Workday;
    }

    /** Gregorian Easter Sunday (anonymous Gregorian algorithm, no ext-calendar needed). */
    public static function easterSunday(int $year): DateTimeImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = ((19 * $a) + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + (2 * $e) + (2 * $i) - $h - $k) % 7;
        $m = intdiv($a + (11 * $h) + (22 * $l), 451);
        $month = intdiv($h + $l - (7 * $m) + 114, 31);
        $day = (($h + $l - (7 * $m) + 114) % 31) + 1;

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day));
    }
}
