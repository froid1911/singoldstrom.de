<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\Dto\HydroDto;
use App\Hydro\HydroProvider;
use App\Place\PlaceRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Hydropower as installed capacity and expected annual yield, sum over all units of the place.
 */
final readonly class HydroController
{
    public function __construct(
        private HydroProvider $hydro,
        private PlaceRequest $placeRequest,
    ) {}

    #[Route('/api/hydro', name: 'api_hydro', methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function hydro(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }
        $response = new JsonResponse(null);
        $response->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | JSON_PRESERVE_ZERO_FRACTION);

        return $response->setData(HydroDto::fromArray($this->hydro->hydro($place)));
    }
}
