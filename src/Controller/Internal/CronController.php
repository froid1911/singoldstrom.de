<?php

declare(strict_types=1);

namespace App\Controller\Internal;

use App\Enum\ImportStatus;
use App\Estimation\IrradianceUpdater;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Called by the all-inkl cronjob every 15 minutes (token as query parameter).
 */
final readonly class CronController
{
    public function __construct(
        private IrradianceUpdater $updater,
    ) {}

    #[Route('/api/internal/cron/irradiance', name: 'internal_cron_irradiance', methods: ['GET', 'POST'])]
    public function irradiance(): JsonResponse
    {
        $run = $this->updater->update();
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
