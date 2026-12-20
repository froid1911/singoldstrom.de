<?php

declare(strict_types=1);

namespace App\Place;

/**
 * Maps German state names to their two-digit official state codes (first two digits of the AGS).
 */
final class PlaceState
{
    /** @var array<string, string> */
    private const array CODES = [
        'Schleswig-Holstein' => '01',
        'Hamburg' => '02',
        'Niedersachsen' => '03',
        'Bremen' => '04',
        'Nordrhein-Westfalen' => '05',
        'Hessen' => '06',
        'Rheinland-Pfalz' => '07',
        'Baden-Württemberg' => '08',
        'Bayern' => '09',
        'Saarland' => '10',
        'Berlin' => '11',
        'Brandenburg' => '12',
        'Mecklenburg-Vorpommern' => '13',
        'Sachsen' => '14',
        'Sachsen-Anhalt' => '15',
        'Thüringen' => '16',
    ];

    public static function code(?string $name): ?string
    {
        return null === $name ? null : self::CODES[$name] ?? null;
    }
}
