<?php

declare(strict_types=1);

namespace App\Place;

/**
 * Resolves a German postal code to its municipality and centre coordinates.
 */
interface PlzGeocoder
{
    /**
     * @throws GeocodingFailed
     */
    public function geocode(string $plz): ?GeocodedPlace;
}
