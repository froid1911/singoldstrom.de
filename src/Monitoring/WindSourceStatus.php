<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Api\LocalTime;
use App\Entity\Place;
use App\Enum\EnergyCarrier;
use App\Enum\ImportStatus;
use App\Enum\ImportType;
use App\Repository\GenerationUnitRepository;
use App\Repository\ImportRunRepository;
use App\Source\SourceDescriptor;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Freshness of the per-place wind forecast and a hint when the place has no wind units.
 */
final readonly class WindSourceStatus
{
    public function __construct(
        private ImportRunRepository $importRuns,
        private GenerationUnitRepository $generationUnits,
        private LocalTime $time,
        #[Autowire('%app.status.wind_warn_minutes%')]
        private int $warnMinutes,
        #[Autowire('%app.status.wind_error_minutes%')]
        private int $errorMinutes,
    ) {}

    /**
     * @return array{key: string, label: string, level: string, lastSuccessAt: ?string, lastRunAt: ?string, lastRunOk: ?bool, dataUntil: ?string, note: ?string}
     */
    public function status(SourceDescriptor $source, Place $place): array
    {
        $latest = $this->importRuns->findLatest(ImportType::WIND, $place);
        $success = $this->importRuns->findLatestSuccessful(ImportType::WIND, $place);
        $successAt = $success?->finishedAt ?? $success?->startedAt;
        $lastRunOk = null === $latest ? null : ImportStatus::Failed !== $latest->status;
        $age = null === $successAt ? null : $this->time->now()->getTimestamp() - $successAt->getTimestamp();
        $windUnits = array_filter(
            $this->generationUnits->findOperating($place),
            static fn(\App\Entity\GenerationUnit $unit): bool => EnergyCarrier::Wind === $unit->carrier,
        );

        return [
            'key' => $source->statusKey(),
            'label' => $source->statusLabel(),
            'level' => match (true) {
                null === $latest => 'unknown',
                null === $age, $age > ($this->errorMinutes * 60) => 'red',
                false === $lastRunOk, $age > ($this->warnMinutes * 60) => 'yellow',
                default => 'green',
            },
            'lastSuccessAt' => null === $successAt ? null : $this->time->format($successAt),
            'lastRunAt' => null === $latest ? null : $this->time->format($latest->finishedAt ?? $latest->startedAt),
            'lastRunOk' => $lastRunOk,
            'dataUntil' => null,
            'note' => [] === $windUnits
                ? 'Keine Windenergieanlagen im MaStR für dieses Gebiet; die Windschätzung entfällt.'
                : null,
        ];
    }
}
