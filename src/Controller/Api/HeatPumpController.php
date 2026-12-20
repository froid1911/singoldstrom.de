<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\Dto\HeatPumpDto;
use App\HeatPump\HeatPumpProvider;
use App\Place\PlaceRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Heat pump weather („Wärmepumpen-Wetter“): guide values from the hourly temperature.
 */
final readonly class HeatPumpController
{
    public function __construct(
        private HeatPumpProvider $heatPump,
        private PlaceRequest $placeRequest,
    ) {}

    #[Route('/api/heat-pump', name: 'api_heat_pump', methods: ['GET'])]
    #[Cache(maxage: 900, public: true)]
    public function heatPump(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        $response = new JsonResponse(null);
        $response->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | JSON_PRESERVE_ZERO_FRACTION);

        return $response->setData(HeatPumpDto::fromArray($this->heatPump->heatPump($place)));
    }
}
