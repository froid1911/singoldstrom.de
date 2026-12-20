<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Api\LocalTime;
use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportStatus;
use App\Enum\ImportType;
use App\Hydro\HydroProvider;
use App\Repository\ImportRunRepository;
use App\Source\SourceDescriptor;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Freshness and the unassigned-unit note of the hydropower source.
 */
final readonly class HydroSourceStatus
{
    public function __construct(
        private ImportRunRepository $importRuns,
        private HydroProvider $hydro,
        private LocalTime $time,
        #[Autowire('%app.status.hydro_warn_minutes%')]
        private int $warnMinutes,
        #[Autowire('%app.status.hydro_error_minutes%')]
        private int $errorMinutes,
    ) {}

    /**
     * @return array{key: string, label: string, level: string, lastSuccessAt: ?string, lastRunAt: ?string, lastRunOk: ?bool, dataUntil: ?string, note: ?string}
     */
    public function status(SourceDescriptor $source, Place $place): array
    {
        $latest = $this->importRuns->findLatest(ImportType::HYDRO, $place);
        $success = $this->importRuns->findLatestSuccessful(ImportType::HYDRO, $place);
        $successAt = self::at($success);
        $lastRunOk = null === $latest ? null : ImportStatus::Failed !== $latest->status;
        $age = null === $successAt ? null : $this->time->now()->getTimestamp() - $successAt->getTimestamp();
        $warnAfter = $this->warnMinutes * 60;
        $errorAfter = $this->errorMinutes * 60;
        $level = match (true) {
            null === $latest => 'unknown',
            null === $age, $age > $errorAfter => 'red',
            false === $lastRunOk, $age > $warnAfter => 'yellow',
            default => 'green',
        };
        $unassigned = $this->hydro->unassignedUnits($place);

        return [
            'key' => $source->statusKey(),
            'label' => $source->statusLabel(),
            'level' => $level,
            'lastSuccessAt' => null === $successAt ? null : $this->time->format($successAt),
            'lastRunAt' => null === $latest ? null : $this->time->format(self::at($latest) ?? $latest->startedAt),
            'lastRunOk' => $lastRunOk,
            'dataUntil' => null,
            'note' => match ($unassigned) {
                0 => null,
                1 => '1 Wasserkraftanlage ist keinem Pegel zugeordnet und zählt nicht mit.',
                default => $unassigned . ' Wasserkraftanlagen sind keinem Pegel zugeordnet und zählen nicht mit.',
            },
        ];
    }

    private static function at(?ImportRun $run): ?\DateTimeImmutable
    {
        return $run?->finishedAt ?? $run?->startedAt;
    }
}
