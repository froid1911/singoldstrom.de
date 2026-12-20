<?php

declare(strict_types=1);

namespace App\Controller\Internal;

use App\Api\PlaceFleet;
use App\Consumption\ConsumptionSourceRegistry;
use App\Entity\ImportRun;
use App\Enum\ImportStatus;
use App\Estimation\IrradianceUpdater;
use App\EvShare\EvShareUpdater;
use App\Monitoring\StaleDataMonitor;
use App\Place\PlaceResolver;
use App\Repository\ImportRunRepository;
use App\Repository\OrientationBucketRepository;
use App\Review\ReferenceYearUpdater;
use App\Weather\WeatherUpdater;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

/**
 * Called by all-inkl cronjobs (token as query parameter): irradiance every 15 minutes (the heat pump weather rides
 * along hourly, in January also last year's reference file), electric car share monthly.
 */
final readonly class CronController
{
    public function __construct(
        private IrradianceUpdater $updater,
        private EvShareUpdater $evShare,
        private WeatherUpdater $weather,
        private ReferenceYearUpdater $referenceYear,
        private PlaceResolver $places,
        private OrientationBucketRepository $buckets,
        private PlaceFleet $fleet,
        private ImportRunRepository $runs,
        private ConsumptionSourceRegistry $consumptionSources,
        private StaleDataMonitor $staleMonitor,
        private LoggerInterface $logger,
    ) {}

    #[Route('/api/internal/cron/irradiance', name: 'internal_cron_irradiance', methods: ['GET', 'POST'])]
    public function irradiance(): JsonResponse
    {
        // A rate-limited run waits about a minute; finish it even if the cron caller gives up earlier
        ignore_user_abort(true);

        $status = ImportStatus::Success;
        $rowCount = 0;
        $messages = [];
        $deferredPlaceIds = $this->runs->deferredPlaceIds();
        foreach ($this->places->all() as $place) {
            // Other places without imported units have nothing to estimate yet. Nationwide aggregate places refresh
            // lazily on visit (PlaceRefresher); the cron only completes aggregate places whose first light refresh
            // deferred auxiliary updates (satellite correction, grid, market, daily values or weather archive).
            if (!$place->isDefault) {
                $buckets = $this->buckets->findAllForPlace($place);
                $aggregate = $this->fleet->aggregate($place);
                if ([] === $buckets || null !== $aggregate && !isset($deferredPlaceIds[$place->id ?? 0])) {
                    continue;
                }
            }
            try {
                $run = $this->updater->update($place);
                if (ImportStatus::Success !== $run->status) {
                    $status = ImportStatus::Failed;
                }
                $rowCount += $run->rowCount;
                $messages[] = sprintf('[%s] %s: %s', $place->plz, $place->displayName(), $run->message ?? '');
            } catch (Throwable $exception) {
                $status = ImportStatus::Failed;
                $messages[] = sprintf('[%s] %s: %s', $place->plz, $place->displayName(), $exception->getMessage());
                $this->logger->error('Irradiance update for {plz} failed: {message}', [
                    'plz' => $place->plz,
                    'message' => $exception->getMessage(),
                ]);
            }
            // The heat pump weather records its own ImportRun and must never change this response
            try {
                $this->weather->updateIfDue($place);
            } catch (Throwable $exception) {
                $this->logger->error('Weather update for {plz} failed: {message}', [
                    'plz' => $place->plz,
                    'message' => $exception->getMessage(),
                ]);
            }
        }
        // In January: last year's reference file for the year review
        try {
            $this->referenceYear->updateIfDue();
        } catch (Throwable $exception) {
            $this->logger->error('Reference year update failed: {message}', [
                'message' => $exception->getMessage(),
            ]);
        }
        try {
            $this->staleMonitor->checkDefaultPlace();
        } catch (Throwable $exception) {
            $this->logger->error('Stale data monitoring failed: {message}', [
                'message' => $exception->getMessage(),
            ]);
        }

        $ok = ImportStatus::Success === $status;

        return new JsonResponse(
            [
                'status' => $status->value,
                'rowCount' => $rowCount,
                'message' => implode(' | ', $messages),
            ],
            $ok ? 200 : 502,
        );
    }

    #[Route('/api/internal/cron/ev-share', name: 'internal_cron_ev_share', methods: ['GET', 'POST'])]
    public function evShare(): JsonResponse
    {
        return self::response($this->evShare->update());
    }

    #[Route('/api/internal/cron/consumption', name: 'internal_cron_consumption', methods: ['GET', 'POST'])]
    public function consumption(): JsonResponse
    {
        $sources = [];
        foreach ($this->consumptionSources->warmable() as $source) {
            $sources[$source->descriptor()->key] = $source->refresh() ? 'ok' : 'failed';
        }
        $ok = [] !== $sources && !in_array('failed', $sources, true);
        $partial = in_array('ok', $sources, true);

        return new JsonResponse(
            [
                'status' => $ok ? 'success' : ($partial ? 'partial' : 'failed'),
                'sources' => $sources,
            ],
            $ok ? 200 : 502,
        );
    }

    private static function response(ImportRun $run): JsonResponse
    {
        $ok = ImportStatus::Success === $run->status;

        return new JsonResponse(
            [
                'status' => $run->status->value,
                'rowCount' => $run->rowCount,
                'message' => $run->message,
            ],
            $ok ? 200 : 502,
        );
    }
}
