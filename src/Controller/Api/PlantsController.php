<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\Dto\PlantsDto;
use App\Place\PlaceRequest;
use App\Plants\PlantProvider;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Plant map (Phase 11): points allowed by the display rule plus the city-wide aggregate, as GeoJSON.
 */
final readonly class PlantsController
{
    public function __construct(
        private PlantProvider $plants,
        private PlaceRequest $placeRequest,
    ) {}

    #[Route('/api/plants', name: 'api_plants', methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function plants(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        $response = new JsonResponse(null);
        $response->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | JSON_PRESERVE_ZERO_FRACTION);
        $response->setData(PlantsDto::fromArray($this->plants->featureCollection($place)));
        $response->headers->set('Content-Type', 'application/geo+json');

        return $response;
    }
}
