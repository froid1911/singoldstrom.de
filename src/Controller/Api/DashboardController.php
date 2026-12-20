<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\BalconyProvider;
use App\Api\BuildoutProvider;
use App\Api\ChangesProvider;
use App\Api\ChargingProvider;
use App\Api\Co2Factor;
use App\Api\Dto\BalconyDto;
use App\Api\Dto\BestTimesDto;
use App\Api\Dto\BuildoutDto;
use App\Api\Dto\ChargingStationsDto;
use App\Api\Dto\EvShareDto;
use App\Api\Dto\GenerationDto;
use App\Api\Dto\MarketDto;
use App\Api\Dto\MetaDto;
use App\Api\Dto\MunicipalDto;
use App\Api\Dto\ScenarioDto;
use App\Api\Dto\SegmentsDto;
use App\Api\Dto\SummaryDto;
use App\Api\EquivalentsMeta;
use App\Api\EvShareProvider;
use App\Api\GenerationProvider;
use App\Api\LocalTime;
use App\Api\MetaProvider;
use App\Api\MunicipalProvider;
use App\Api\ScenarioAssumptions;
use App\Api\ScenarioProvider;
use App\Api\SegmentProvider;
use App\Api\SummaryProvider;
use App\Grid\BestTimesProvider;
use App\Market\MarketProvider;
use App\Place\PlaceRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Public, read-only JSON API of the dashboard.
 */
final readonly class DashboardController
{
    public function __construct(
        private SummaryProvider $summary,
        private GenerationProvider $generation,
        private BuildoutProvider $buildout,
        private SegmentProvider $segments,
        private MetaProvider $meta,
        private ChargingProvider $charging,
        private LocalTime $time,
        private BestTimesProvider $bestTimes,
        private MarketProvider $market,
        private ChangesProvider $changes,
        private EquivalentsMeta $equivalents,
        private MunicipalProvider $municipal,
        private ScenarioProvider $scenario,
        private EvShareProvider $evShare,
        private ScenarioAssumptions $scenarioAssumptions,
        private Co2Factor $co2,
        private BalconyProvider $balcony,
        private PlaceRequest $placeRequest,
    ) {}

    /**
     * Floats stay floats (0.0 instead of 0), so clients get stable types.
     */
    private static function json(mixed $data, int $status = 200): JsonResponse
    {
        $response = new JsonResponse(null, $status);
        $response->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | JSON_PRESERVE_ZERO_FRACTION);

        return $response->setData($data);
    }

    #[Route('/api/summary', name: 'api_summary', methods: ['GET'])]
    #[Cache(maxage: 300, public: true)]
    public function summary(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        return self::json(SummaryDto::fromArray($this->summary->summary($place)));
    }

    #[Route('/api/generation', name: 'api_generation', methods: ['GET'])]
    #[Cache(maxage: 300, public: true)]
    public function generation(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }
        $date = $request->query->getString('date');
        $day = '' === $date ? $this->time->today() : $this->time->parseDate($date);
        if (null === $day) {
            return self::json(['error' => 'Parameter "date" must be YYYY-MM-DD.'], 400);
        }

        return self::json(GenerationDto::fromArray($this->generation->day($place, $day)));
    }

    #[Route('/api/buildout', name: 'api_buildout', methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function buildout(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        return self::json(BuildoutDto::fromArray([
            'years' => $this->buildout->years($place),
            'latestChanges' => $this->changes->latest($place),
        ]));
    }

    #[Route('/api/segments', name: 'api_segments', methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function segments(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        return self::json(SegmentsDto::fromArray($this->segments->segments($place)));
    }

    #[Route('/api/balcony', name: 'api_balcony', methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function balcony(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        return self::json(BalconyDto::fromArray($this->balcony->balcony($place)));
    }

    #[Route('/api/charging-stations', name: 'api_charging_stations', methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function chargingStations(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        $bbox = $request->query->getString('bbox');
        $zoomRaw = $request->query->getString('zoom');
        $zoom = '' !== $zoomRaw && ctype_digit($zoomRaw) ? (int) $zoomRaw : null;
        $response = self::json(ChargingStationsDto::fromArray($this->charging->featureCollection(
            $place,
            '' === $bbox ? null : $bbox,
            $zoom,
        )));
        $response->headers->set('Content-Type', 'application/geo+json');

        return $response;
    }

    #[Route('/api/meta', name: 'api_meta', methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function meta(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        $meta = $this->meta->meta($place);
        $assumptions = is_array($meta['assumptions'] ?? null) ? $meta['assumptions'] : [];

        return self::json(MetaDto::fromArray([
            ...$meta,
            'assumptions' => [...$assumptions, 'scenario' => $this->scenarioAssumptions->assumptions()],
            'equivalents' => $this->equivalents->equivalents(),
            'co2' => $this->co2->meta(),
        ]));
    }

    #[Route('/api/best-times', name: 'api_best_times', methods: ['GET'])]
    #[Cache(maxage: 300, public: true)]
    public function bestTimes(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        return self::json(BestTimesDto::fromArray($this->bestTimes->bestTimes($place)));
    }

    #[Route('/api/market', name: 'api_market', methods: ['GET'])]
    #[Cache(maxage: 300, public: true)]
    public function market(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        return self::json(MarketDto::fromArray($this->market->market($place)));
    }

    #[Route('/api/municipal', name: 'api_municipal', methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function municipal(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        return self::json(MunicipalDto::fromArray($this->municipal->municipal($place)));
    }

    /**
     * Without a reference year there is nothing to simulate; the 503 must not be cached publicly.
     */
    #[Route('/api/scenario', name: 'api_scenario', methods: ['GET'])]
    public function scenario(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        $data = $this->scenario->scenario($place);
        if (null === $data) {
            $message = $place->isDefault
                ? 'Reference year missing. Run app:scenario:build-reference.'
                : 'Scenario reference data unavailable for this place.';
            $response = self::json(['error' => $message], 503);
            $response->setPrivate();
            $response->headers->addCacheControlDirective('no-store');

            return $response;
        }

        $response = self::json(ScenarioDto::fromArray($data));
        $response->setPublic();
        $response->setMaxAge(86_400);

        return $response;
    }

    #[Route('/api/ev-share', name: 'api_ev_share', methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function evShare(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        return self::json(EvShareDto::fromArray($this->evShare->evShare($place)));
    }
}
