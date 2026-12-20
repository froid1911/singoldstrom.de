<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Api\LocalTime;
use App\Repository\GridMixRepository;
use App\Source\SourceDescriptor;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Freshness of the stored German power mix at the grid page.
 */
final readonly class PowerMixSourceStatus
{
    public function __construct(
        private GridMixRepository $mixes,
        private LocalTime $time,
        #[Autowire('%app.grid.mix_max_age_hours%')]
        private int $maxAgeHours,
    ) {}

    /**
     * @return array{key: string, label: string, level: string, lastSuccessAt: ?string, lastRunAt: ?string, lastRunOk: ?bool, dataUntil: ?string}
     */
    public function status(SourceDescriptor $source): array
    {
        $fetchedAt = $this->mixes->findLatestFetchedAt();
        $until = $this->mixes->findLatest()?->timestamp;
        $age = null === $until ? null : $this->time->now()->getTimestamp() - $until->getTimestamp();

        return [
            'key' => $source->statusKey(),
            'label' => $source->statusLabel(),
            'level' => match (true) {
                null === $age => 'unknown',
                $age > ($this->maxAgeHours * 3600) => 'red',
                default => 'green',
            },
            'lastSuccessAt' => null === $fetchedAt ? null : $this->time->format($fetchedAt),
            'lastRunAt' => null === $fetchedAt ? null : $this->time->format($fetchedAt),
            'lastRunOk' => null,
            'dataUntil' => null === $until ? null : $this->time->format($until),
        ];
    }
}
