<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Place\PlaceScope;

/**
 * Single source of truth for a consumption source: metadata, precedence, cache policy and place applicability.
 * Orchestrators (resolver, warmup, cron, meta) read this descriptor instead of keeping their own city tables.
 */
final readonly class ConsumptionSourceDescriptor
{
    public function __construct(
        public string $key,
        public string $name,
        public string $publisher,
        public string $url,
        public string $license,
        public int $priority,
        public ?string $cachePrefix,
        public ?int $maxAgeDays,
        public PlaceScope $scope,
    ) {}
}
