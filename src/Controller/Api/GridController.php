<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\Dto\GridFrequencyDto;
use App\Api\Dto\GridMixDto;
use App\Api\Dto\GridPricesDto;
use App\Grid\ForecastProvider;
use App\Grid\FrequencyProvider;
use App\Grid\FrequencyUnavailableException;
use App\Grid\PowerMixProvider;
use App\Grid\PriceHistoryProvider;
use App\Grid\SolarShareProvider;
use App\Place\PlaceRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Electricity grid (page /netz): price history, German power mix and grid frequency.
 */
final readonly class GridController
{
    public function __construct(
        private PriceHistoryProvider $prices,
        private PowerMixProvider $mix,
        private FrequencyProvider $frequency,
        private PlaceRequest $placeRequest,
        private SolarShareProvider $solarShare,
        private ForecastProvider $forecast,
    ) {}

    #[Route('/api/grid/prices', name: 'api_grid_prices', methods: ['GET'])]
    #[Cache(maxage: 900, public: true)]
    public function prices(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        return self::json(GridPricesDto::fromArray($this->prices->history($place)));
    }

    /**
     * An answer without data is cached for a minute only, so the card fills soon after the next cron run.
     */
    #[Route('/api/grid/mix', name: 'api_grid_mix', methods: ['GET'])]
    public function mix(): JsonResponse
    {
        $mix = GridMixDto::fromArray($this->mix->mix());
        $response = self::json($mix);
        $response->setPublic();
        $response->setMaxAge(null === $mix->timestamp ? 60 : 900);

        return $response;
    }

    /**
     * Germany's solar and load forecast for the day curve. Empty until the cron has fetched it.
     */
    #[Route('/api/grid/forecast', name: 'api_grid_forecast', methods: ['GET'])]
    public function forecast(): JsonResponse
    {
        $forecast = $this->forecast->today();
        $response = self::json($forecast);
        $response->setPublic();
        $response->setMaxAge([] === $forecast['points'] ? 60 : 900);

        return $response;
    }

    /**
     * Like the power mix it rests on: an answer without data is cached for a minute only.
     */
    #[Route('/api/solar-share', name: 'api_solar_share', methods: ['GET'])]
    public function solarShare(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }
        $share = $this->solarShare->share($place);
        $response = self::json($share);
        $response->setPublic();
        $response->setMaxAge(null === $share['timestamp'] ? 60 : 300);

        return $response;
    }

    /**
     * Not cached as a whole: the provider keeps the reading for 30 seconds and the 503 must not stick.
     */
    #[Route('/api/grid/frequency', name: 'api_grid_frequency', methods: ['GET'])]
    public function frequency(): JsonResponse
    {
        try {
            $response = self::json(GridFrequencyDto::fromArray($this->frequency->frequency()));
        } catch (FrequencyUnavailableException) {
            $response = new JsonResponse(['error' => 'frequency unavailable'], Response::HTTP_SERVICE_UNAVAILABLE);
            $response->headers->set('Cache-Control', 'no-store');

            return $response;
        }
        $response->setPublic();
        $response->setMaxAge(30);

        return $response;
    }

    private static function json(mixed $data): JsonResponse
    {
        $response = new JsonResponse(null);
        $response->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | JSON_PRESERVE_ZERO_FRACTION);

        return $response->setData($data);
    }
}
