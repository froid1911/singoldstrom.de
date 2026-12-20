<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Api\LocalTime;
use App\Repository\GridForecastRepository;
use App\Source\SourceDescriptor;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Freshness of Germany's solar and load forecast and a warning when only one series arrived.
 */
final readonly class GridForecastSourceStatus
{
    public function __construct(
        private GridForecastRepository $forecasts,
        private LocalTime $time,
        #[Autowire('%app.grid.forecast_max_age_hours%')]
        private int $maxAgeHours,
    ) {}

    /**
     * @return array{key: string, label: string, level: string, lastSuccessAt: ?string, lastRunAt: ?string, lastRunOk: ?bool, dataUntil: ?string}
     */
    public function status(SourceDescriptor $source): array
    {
        $fetchedAt = $this->forecasts->findLatestFetchedAt();
        $until = $this->forecasts->findLatest()?->timestamp;
        $age = null === $fetchedAt ? null : $this->time->now()->getTimestamp() - $fetchedAt->getTimestamp();
        $today = $this->forecasts->seriesBetween(...$this->time->dayRange($this->time->today()));

        return [
            'key' => $source->statusKey(),
            'label' => $source->statusLabel(),
            'level' => match (true) {
                null === $age => 'unknown',
                $age > ($this->maxAgeHours * 3600) => 'red',
                $today['solar'] !== $today['load'] => 'yellow',
                default => 'green',
            },
            'lastSuccessAt' => null === $fetchedAt ? null : $this->time->format($fetchedAt),
            'lastRunAt' => null === $fetchedAt ? null : $this->time->format($fetchedAt),
            'lastRunOk' => null,
            'dataUntil' => null === $until ? null : $this->time->format($until),
        ];
    }
}
