<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\Dto\WindDto;
use App\Place\PlaceRequest;
use App\Wind\WindProvider;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Local wind estimate from MaStR wind capacity and the hourly forecast wind speed.
 */
final readonly class WindController
{
    public function __construct(
        private WindProvider $wind,
        private PlaceRequest $placeRequest,
    ) {}

    #[Route('/api/wind', name: 'api_wind', methods: ['GET'])]
    #[Cache(maxage: 900, public: true)]
    public function wind(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }
        $response = new JsonResponse(null);
        $response->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | JSON_PRESERVE_ZERO_FRACTION);

        return $response->setData(WindDto::fromArray($this->wind->wind($place)));
    }
}
