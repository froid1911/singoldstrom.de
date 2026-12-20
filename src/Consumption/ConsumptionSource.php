<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;

/**
 * A place-scoped source for annual electricity consumption. Sources are ordered by descriptor priority; the first
 * source returning data wins. External failures are handled inside a source so the resolver can try the next one.
 */
interface ConsumptionSource
{
    public function descriptor(): ConsumptionSourceDescriptor;

    public function data(Place $place): ?ConsumptionData;
}
