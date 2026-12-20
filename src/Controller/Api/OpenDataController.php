<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\Dto\NowDto;
use App\Api\Dto\StatusResponseDto;
use App\Api\LocalTime;
use App\Api\NowProvider;
use App\Api\RecordsProvider;
use App\Calendar\BestTimesCalendar;
use App\Export\DataExport;
use App\Monitoring\SourceStatus;
use App\Place\PlaceRequest;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Public, read-only endpoints of Phase 8 and 12: records, status, calendar, downloads, the compact "now" answer and the
 * OpenAPI document.
 */
final readonly class OpenDataController
{
    public function __construct(
        private RecordsProvider $records,
        private SourceStatus $status,
        private LocalTime $time,
        private BestTimesCalendar $calendar,
        private DataExport $export,
        private PlaceRequest $placeRequest,
        private NowProvider $now,
        #[Autowire('%kernel.project_dir%/config/openapi.json')]
        private string $openApiFile,
    ) {}

    private static function json(mixed $data): JsonResponse
    {
        $response = new JsonResponse();
        $response->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | JSON_PRESERVE_ZERO_FRACTION);

        return $response->setData($data);
    }

    #[Route('/api/records', name: 'api_records', methods: ['GET'])]
    #[Cache(maxage: 300, public: true)]
    public function records(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        return self::json($this->records->records($place));
    }

    #[Route('/api/now', name: 'api_now', methods: ['GET'])]
    #[Cache(maxage: 300, public: true)]
    public function now(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        return self::json(NowDto::fromArray($this->now->now($place)));
    }

    #[Route('/api/openapi.json', name: 'api_openapi', methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function openApi(): JsonResponse
    {
        return JsonResponse::fromJsonString((string) file_get_contents($this->openApiFile));
    }

    #[Route('/api/status', name: 'api_status', methods: ['GET'])]
    #[Cache(maxage: 60, public: true)]
    public function status(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        return self::json(StatusResponseDto::fromArray([
            'sources' => $this->status->sources($place),
            'checkedAt' => $this->time->format($this->time->now()),
        ]));
    }

    #[Route('/api/best-times.ics', name: 'api_best_times_ics', methods: ['GET'])]
    #[Cache(maxage: 1800, public: true)]
    public function bestTimesCalendar(Request $request): Response
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        return new Response($this->calendar->ics($request->getSchemeAndHttpHost(), $place), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="singoldstrom-gruene-stunden.ics"',
        ]);
    }

    #[Route('/api/data/{name}.csv', name: 'api_data_csv', requirements: ['name' => '[a-z-]+'], methods: ['GET'])]
    public function data(string $name, Request $request): Response
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        $file = $this->export->csv($name, $place);
        if (null === $file) {
            throw new NotFoundHttpException();
        }

        $response = new Response($file['body'], 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => sprintf('attachment; filename="singoldstrom-%s.csv"', $name),
            'Link' => sprintf('<%s>; rel="license"', $file['license']),
        ]);
        $response->setPublic();
        $response->setMaxAge(3600);

        return $response;
    }
}
