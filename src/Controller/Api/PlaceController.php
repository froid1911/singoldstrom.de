<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\Aggregate;
use App\Api\Dto\AreaDetailsDto;
use App\Api\Dto\PlaceDetailsDto;
use App\Api\Dto\PlaceNearbyResponseDto;
use App\Api\Dto\PlaceSearchResponseDto;
use App\Api\Dto\PlacesResponseDto;
use App\Api\Dto\QuickPicksResponseDto;
use App\Entity\Place;
use App\Place\GeocodingFailed;
use App\Place\PlaceQuickPicks;
use App\Place\PlaceResolver;
use App\Place\PlaceSearchService;
use App\Place\PlzDirectory;
use App\Place\PlzDirectoryEntry;
use App\Place\RegionAggregateProvider;
use App\Repository\PlaceRepository;
use App\Repository\PvUnitRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Known places, postal code lookup, region details and type-ahead search over the bundled German directories.
 */
final readonly class PlaceController
{
    private const int QUERY_MAX_LENGTH = 60;
    private const int SEARCH_MIN_LENGTH = 2;
    private const float NEARBY_MAX_KM = 10.0;

    public function __construct(
        private PlaceResolver $places,
        private PvUnitRepository $pvUnits,
        private PlaceRepository $placeRepository,
        private PlzDirectory $directory,
        private PlaceSearchService $search,
        private RegionAggregateProvider $regionAggregates,
        private PlaceQuickPicks $quickPicks,
    ) {}

    #[Route('/api/places', name: 'api_places', methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function places(): JsonResponse
    {
        return self::json(PlacesResponseDto::fromArray([
            'places' => array_map(static fn(Place $place): array => $place->toArray(), $this->places->all()),
        ]));
    }

    #[Route('/api/places/search', name: 'api_place_search', methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function search(Request $request): JsonResponse
    {
        $query = trim($request->query->getString('q'));
        if (mb_strlen($query) > self::QUERY_MAX_LENGTH) {
            $query = mb_substr($query, 0, self::QUERY_MAX_LENGTH);
        }

        return self::json(PlaceSearchResponseDto::fromArray([
            'results' => mb_strlen($query) < self::SEARCH_MIN_LENGTH ? [] : $this->search->search($query),
        ]));
    }

    #[Route('/api/places/quick-picks', name: 'api_place_quick_picks', methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function quickPicks(): JsonResponse
    {
        return self::json(QuickPicksResponseDto::fromArray(['picks' => $this->quickPicks->all()]));
    }

    #[Route('/api/places/nearby', name: 'api_place_nearby', methods: ['GET'])]
    public function nearby(Request $request): JsonResponse
    {
        $latitude = filter_var($request->query->getString('latitude'), FILTER_VALIDATE_FLOAT);
        $longitude = filter_var($request->query->getString('longitude'), FILTER_VALIDATE_FLOAT);
        if (
            false === $latitude
            || false === $longitude
            || $latitude < -90.0
            || $latitude > 90.0
            || $longitude < -180.0
            || $longitude > 180.0
        ) {
            return self::json(['error' => 'Parameter "latitude" and "longitude" must be valid coordinates.'], 400);
        }
        $entry = $this->directory->nearest($latitude, $longitude, self::NEARBY_MAX_KM);
        if (null === $entry) {
            return self::json(['error' => 'Kein Ort in der Nähe gefunden.'], 404);
        }
        $known = $this->placeRepository->findByPlz($entry->plz);

        return self::json(PlaceNearbyResponseDto::fromArray([
            'place' => $known?->toArray() ?? self::entryArray($entry),
        ]));
    }

    #[Route('/api/areas/{key}', name: 'api_area', methods: ['GET'])]
    public function area(string $key): JsonResponse
    {
        if (1 !== preg_match('/^[a-z0-9-]{2,64}$/', $key)) {
            return self::json(['error' => 'Parameter "key" must be a valid area key.'], 400);
        }
        try {
            $place = $this->places->findOrCreateArea($key);
        } catch (GeocodingFailed $exception) {
            return self::json(['error' => $exception->getMessage()], 503);
        }
        if (null === $place) {
            return self::json(['error' => sprintf('Gebiet "%s" wurde nicht gefunden.', $key)], 404);
        }
        $data = $place->toArray();
        unset($data['plz']);

        return self::json(AreaDetailsDto::fromArray([
            ...$data,
            'kind' => 'area',
            'key' => $place->plz,
            'level' => $place->kind->value,
            'plzCount' => count($place->postalCodes),
            ...self::areaAvailability($place),
        ]));
    }

    #[Route('/api/places/{plz}', name: 'api_place', methods: ['GET'])]
    public function place(string $plz): JsonResponse
    {
        if (1 !== preg_match('/^\d{5}$/', $plz)) {
            return self::json(['error' => 'Parameter "plz" must be a 5-digit German postal code.'], 400);
        }

        try {
            $place = $this->places->findOrCreate($plz);
        } catch (GeocodingFailed $exception) {
            return self::json(['error' => $exception->getMessage()], 503);
        }
        if (null === $place) {
            return self::json(['error' => sprintf('PLZ %s wurde nicht gefunden.', $plz)], 404);
        }

        $response = self::json(PlaceDetailsDto::fromArray([
            ...$place->toArray(),
            'dataAvailable' => count($this->pvUnits->findOperating($place)) > 0,
            'aliases' => $this->directory->find($place->plz)->aliases ?? [],
        ]));
        $response->setPublic();
        $response->setMaxAge(3600);

        return $response;
    }

    /**
     * @return array{dataAvailable: bool}
     */
    private function areaAvailability(Place $place): array
    {
        $aggregate = $this->regionAggregates->data($place->plz);
        $operating = Aggregate::section(Aggregate::section($aggregate, 'pv'), 'operating');

        return ['dataAvailable' => Aggregate::int($operating, 'units') > 0];
    }

    /**
     * @return array{plz: string, name: string, displayName: string, district: null, state: ?string, latitude: float, longitude: float, isDefault: bool, known: bool}
     */
    private static function entryArray(PlzDirectoryEntry $entry): array
    {
        return [...$entry->toArray(), 'known' => false];
    }

    private static function json(mixed $data, int $status = 200): JsonResponse
    {
        $response = new JsonResponse(null, $status);
        $response->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | JSON_PRESERVE_ZERO_FRACTION);

        return $response->setData($data);
    }
}
