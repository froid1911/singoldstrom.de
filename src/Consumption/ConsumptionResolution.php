<?php

declare(strict_types=1);

namespace App\Consumption;

/**
 * Result of resolving consumption data. Keeps "no applicable source" separate from "source failed", so callers and
 * monitoring can distinguish the two without inspecting logs.
 */
final readonly class ConsumptionResolution
{
    /**
     * @param list<string> $failedSources
     */
    public function __construct(
        public ?ConsumptionData $data,
        public array $failedSources = [],
    ) {}

    public function availability(): string
    {
        if (null !== $this->data) {
            return 'available';
        }

        return [] === $this->failedSources ? 'missing' : 'failed';
    }
}
