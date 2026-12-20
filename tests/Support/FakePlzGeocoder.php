<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Place\GeocodedPlace;
use App\Place\GeocodingFailed;
use App\Place\PlzGeocoder;
use Override;

/**
 * In-memory geocoder for tests: answers from a map and records the calls.
 */
final class FakePlzGeocoder implements PlzGeocoder
{
    /** @var array<int|string, GeocodedPlace|null> */
    public array $results = [];

    /** @var list<string> */
    public array $calls = [];

    public ?GeocodingFailed $failure = null;

    #[Override]
    public function geocode(string $plz): ?GeocodedPlace
    {
        $this->calls[] = $plz;
        if (null !== $this->failure) {
            throw $this->failure;
        }

        return $this->results[$plz] ?? null;
    }
}
