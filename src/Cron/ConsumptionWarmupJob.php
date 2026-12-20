<?php

declare(strict_types=1);

namespace App\Cron;

use App\Consumption\ConsumptionSourceRegistry;

/**
 * Warms all refreshable consumption datasets and returns a serialisable status map.
 */
final readonly class ConsumptionWarmupJob
{
    public function __construct(
        private ConsumptionSourceRegistry $sources,
    ) {}

    /**
     * @return array{status: string, sources: array<string, string>}
     */
    public function run(): array
    {
        $sources = [];
        foreach ($this->sources->warmable() as $source) {
            $sources[$source->descriptor()->key] = $source->refresh() ? 'ok' : 'failed';
        }
        $ok = [] !== $sources && !in_array('failed', $sources, true);
        $partial = in_array('ok', $sources, true);
        $status = 'failed';
        if ($ok) {
            $status = 'success';
        } elseif ($partial) {
            $status = 'partial';
        }

        return ['status' => $status, 'sources' => $sources];
    }
}
