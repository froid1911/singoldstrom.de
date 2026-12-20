<?php

declare(strict_types=1);

namespace App\Controller\Internal;

use App\Cron\ConsumptionWarmupJob;
use App\Cron\CronRunResult;
use App\Cron\EvShareCronJob;
use App\Cron\IrradianceCronJob;
use App\Enum\ImportStatus;
use App\Grid\ForecastUpdater;
use App\Grid\PowerMixUpdater;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

/**
 * Thin HTTP boundary for scheduled jobs. The actual work is encapsulated in App\Cron\* jobs; the irradiance cron
 * also updates the German power mix when due.
 */
final readonly class CronController
{
    public function __construct(
        private IrradianceCronJob $irradiance,
        private EvShareCronJob $evShare,
        private ConsumptionWarmupJob $consumption,
        private PowerMixUpdater $powerMix,
        private ForecastUpdater $forecast,
        private LoggerInterface $logger,
    ) {}

    #[Route('/api/internal/cron/irradiance', name: 'internal_cron_irradiance', methods: ['GET', 'POST'])]
    public function irradiance(): JsonResponse
    {
        $result = $this->irradiance->run();

        // The German power mix for /netz reports its own failure and must never change this response either
        try {
            $mix = $this->powerMix->updateIfDue();
            if (str_starts_with($mix, 'power mix failed')) {
                $this->logger->error($mix);
            }
        } catch (Throwable $exception) {
            $this->logger->error('Power mix update failed: {message}', ['message' => $exception->getMessage()]);
        }
        // Germany's forecast for the day curve: the same rule
        try {
            $forecast = $this->forecast->updateIfDue();
            if (str_contains($forecast, 'failed')) {
                $this->logger->error($forecast);
            }
        } catch (Throwable $exception) {
            $this->logger->error('Forecast update failed: {message}', ['message' => $exception->getMessage()]);
        }

        return self::response($result);
    }

    #[Route('/api/internal/cron/ev-share', name: 'internal_cron_ev_share', methods: ['GET', 'POST'])]
    public function evShare(): JsonResponse
    {
        return self::response($this->evShare->run());
    }

    #[Route('/api/internal/cron/consumption', name: 'internal_cron_consumption', methods: ['GET', 'POST'])]
    public function consumption(): JsonResponse
    {
        $result = $this->consumption->run();
        $ok = 'success' === $result['status'];

        return new JsonResponse($result, $ok ? 200 : 502);
    }

    private static function response(CronRunResult $result): JsonResponse
    {
        $ok = ImportStatus::Success === $result->status;

        return new JsonResponse(
            [
                'status' => $result->status->value,
                'rowCount' => $result->rowCount,
                'message' => $result->message,
            ],
            $ok ? 200 : 502,
        );
    }
}
