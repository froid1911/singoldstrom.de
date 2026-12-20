<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\CityMixProvider;
use App\Api\Dto\CityMixDto;
use App\Place\PlaceRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Generation mix of the city: installed capacity by kind from the MaStR, solar with the current estimate.
 */
final readonly class CityMixController
{
    public function __construct(
        private CityMixProvider $mix,
        private PlaceRequest $placeRequest,
    ) {}

    #[Route('/api/mix', name: 'api_mix', methods: ['GET'])]
    #[Cache(maxage: 900, public: true)]
    public function mix(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }
        $response = new JsonResponse(null);
        $response->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | JSON_PRESERVE_ZERO_FRACTION);
        $response->setData(CityMixDto::fromArray($this->mix->mix($place)));

        return $response;
    }
}
