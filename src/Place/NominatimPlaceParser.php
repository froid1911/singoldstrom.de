<?php

declare(strict_types=1);

namespace App\Place;

/**
 * Parses one Nominatim search result (format=jsonv2, addressdetails=1) into a GeocodedPlace.
 */
final class NominatimPlaceParser
{
    private const array NAME_KEYS = ['city', 'town', 'village', 'municipality'];
    private const array DISTRICT_KEYS = ['borough', 'suburb'];

    private const array STATES = [
        'DE-BW' => 'Baden-Württemberg',
        'DE-BY' => 'Bayern',
        'DE-BE' => 'Berlin',
        'DE-BB' => 'Brandenburg',
        'DE-HB' => 'Bremen',
        'DE-HH' => 'Hamburg',
        'DE-HE' => 'Hessen',
        'DE-MV' => 'Mecklenburg-Vorpommern',
        'DE-NI' => 'Niedersachsen',
        'DE-NW' => 'Nordrhein-Westfalen',
        'DE-RP' => 'Rheinland-Pfalz',
        'DE-SL' => 'Saarland',
        'DE-SN' => 'Sachsen',
        'DE-ST' => 'Sachsen-Anhalt',
        'DE-SH' => 'Schleswig-Holstein',
        'DE-TH' => 'Thüringen',
    ];

    /**
     * @param array<array-key, mixed> $item one result of the Nominatim search
     */
    public static function parse(array $item, string $plz): ?GeocodedPlace
    {
        $latitude = self::number($item['lat'] ?? null);
        $longitude = self::number($item['lon'] ?? null);
        if (null === $latitude || null === $longitude) {
            return null;
        }
        $address = is_array($item['address'] ?? null) ? $item['address'] : [];
        $name = self::firstText($address, self::NAME_KEYS) ?? self::firstText($item, ['name']);
        if (null === $name || $name === $plz) {
            return null;
        }

        return new GeocodedPlace(
            $name,
            $latitude,
            $longitude,
            self::firstText($address, self::DISTRICT_KEYS),
            self::state($address),
        );
    }

    /**
     * @param array<array-key, mixed> $address
     */
    private static function state(array $address): ?string
    {
        $state = self::firstText($address, ['state']);
        if (null !== $state) {
            return $state;
        }
        $iso = self::firstText($address, ['ISO3166-2-lvl4']);

        return null === $iso ? null : self::STATES[$iso] ?? null;
    }

    /**
     * @param array<array-key, mixed> $data
     * @param list<string> $keys
     */
    private static function firstText(array $data, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = $data[$key] ?? null;
            if (is_string($value) && '' !== trim($value)) {
                return trim($value);
            }
        }

        return null;
    }

    private static function number(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
