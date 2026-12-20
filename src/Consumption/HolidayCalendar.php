<?php

declare(strict_types=1);

namespace App\Consumption;

use DateTimeImmutable;

/**
 * Public holidays of the German states used for the BDEW day types. Nationwide holidays apply in every state;
 * state-specific holidays are added only for the matching Bundesland. Mariä Himmelfahrt in Bavaria is municipal
 * and is added only for explicitly configured places.
 */
final class HolidayCalendar
{
    /** @var array<string, true> */
    private const array EPIPHANY = ['Baden-Württemberg' => true, 'Bayern' => true, 'Sachsen-Anhalt' => true];

    /** @var array<string, true> */
    private const array CORPUS_CHRISTI = [
        'Baden-Württemberg' => true,
        'Bayern' => true,
        'Hessen' => true,
        'Nordrhein-Westfalen' => true,
        'Rheinland-Pfalz' => true,
        'Saarland' => true,
    ];

    /** @var array<string, true> */
    private const array ASSUMPTION = ['Saarland' => true];

    /** @var array<string, true> */
    private const array REFORMATION = [
        'Brandenburg' => true,
        'Bremen' => true,
        'Hamburg' => true,
        'Mecklenburg-Vorpommern' => true,
        'Niedersachsen' => true,
        'Sachsen' => true,
        'Sachsen-Anhalt' => true,
        'Schleswig-Holstein' => true,
        'Thüringen' => true,
    ];

    /** @var array<string, true> */
    private const array ALL_SAINTS = [
        'Baden-Württemberg' => true,
        'Bayern' => true,
        'Nordrhein-Westfalen' => true,
        'Rheinland-Pfalz' => true,
        'Saarland' => true,
    ];

    /**
     * @return array<string, true>
     */
    public function holidaysForYear(int $year, ?string $state, bool $bavarianAssumption = false): array
    {
        $state ??= '';
        $easter = DayTypeResolver::easterSunday($year);
        $days = [
            sprintf('%04d-01-01', $year),
            $easter->modify('-2 days')->format('Y-m-d'),
            $easter->modify('+1 day')->format('Y-m-d'),
            sprintf('%04d-05-01', $year),
            $easter->modify('+39 days')->format('Y-m-d'),
            $easter->modify('+50 days')->format('Y-m-d'),
            sprintf('%04d-10-03', $year),
            sprintf('%04d-12-25', $year),
            sprintf('%04d-12-26', $year),
        ];
        if (array_key_exists($state, self::EPIPHANY)) {
            $days[] = sprintf('%04d-01-06', $year);
        }
        if (array_key_exists($state, self::CORPUS_CHRISTI)) {
            $days[] = $easter->modify('+60 days')->format('Y-m-d');
        }
        $assumptionStates = match ($bavarianAssumption) {
            true => self::ASSUMPTION + ['Bayern' => true],
            false => self::ASSUMPTION,
        };
        if (array_key_exists($state, $assumptionStates)) {
            $days[] = sprintf('%04d-08-15', $year);
        }
        if (array_key_exists($state, self::REFORMATION)) {
            $days[] = sprintf('%04d-10-31', $year);
        }
        if (array_key_exists($state, self::ALL_SAINTS)) {
            $days[] = sprintf('%04d-11-01', $year);
        }
        if ('Sachsen' === $state) {
            $days[] = self::repentanceDay($year);
        }
        if ('Berlin' === $state && $year >= 2019 || 'Mecklenburg-Vorpommern' === $state && $year >= 2023) {
            $days[] = sprintf('%04d-03-08', $year);
        }

        return array_fill_keys($days, true);
    }

    /** Wednesday strictly before 23 November (Buß- und Bettag, Saxony only). */
    private static function repentanceDay(int $year): string
    {
        $november23 = new DateTimeImmutable(sprintf('%04d-11-23', $year));
        $offset = ((int) $november23->format('N') - 3 + 7) % 7;
        if (0 === $offset) {
            $offset = 7;
        }

        return $november23->modify(sprintf('-%d days', $offset))->format('Y-m-d');
    }
}
