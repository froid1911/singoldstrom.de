<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * A consumption source whose cache can be warmed explicitly (cron or app:consumption:warm).
 */
interface RefreshableConsumptionSource extends ConsumptionSource
{
    public function refresh(): bool;
}
