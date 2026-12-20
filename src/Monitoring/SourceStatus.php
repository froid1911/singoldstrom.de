<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Api\LocalTime;
use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportStatus;
use App\Repository\EvShareRepository;
use App\Repository\GridSignalRepository;
use App\Repository\ImportRunRepository;
use App\Review\ReferenceYearFiles;
use App\Source\SourceDescriptor;
use App\Source\SourceRegistry;
use App\Source\SourceStatusKind;
use DateTimeImmutable;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Public status per data source for /status. Red uses the same limits as DataHealth (banner "Daten veraltet"),
 * yellow warns earlier. Never exposes ImportRun::$message: it may hold exception texts, paths or URLs.
 */
final readonly class SourceStatus
{
    public function __construct(
        private ImportRunRepository $importRuns,
        private GridSignalRepository $gridSignals,
        private SourceRegistry $sourceRegistry,
        private ImportStatusResolver $importStatus,
        private EvShareRepository $evShareRows,
        private ReferenceYearFiles $referenceYears,
        private LocalTime $time,
        #[Autowire('%app.ev_share.max_age_days%')]
        private int $evShareMaxAgeDays,
        #[Autowire('%app.best_times.stale_hour%')]
        private int $priceStaleHour,
    ) {}

    /**
     * @return list<array{key: string, label: string, level: string, lastSuccessAt: ?string, lastRunAt: ?string, lastRunOk: ?bool, dataUntil: ?string}>
     */
    public function sources(Place $place): array
    {
        $result = [];
        foreach ($this->sourceRegistry->statusSources() as $source) {
            $result[] = match ($source->statusKind) {
                SourceStatusKind::Import => $this->importStatus->status($source, $place),
                SourceStatusKind::Prices => $this->prices($source, $place),
                SourceStatusKind::EvShare => $this->evShare($source),
                SourceStatusKind::ReferenceYear => $this->referenceYear($source),
                null => throw new \LogicException('Status source without status kind: ' . $source->key),
            };
        }

        return $result;
    }

    /**
     * @return array{key: string, label: string, level: string, lastSuccessAt: ?string, lastRunAt: ?string, lastRunOk: ?bool, dataUntil: ?string}
     */
    private function evShare(SourceDescriptor $source): array
    {
        $type = $source->importType ?? throw new \LogicException('evShare source needs an import type.');
        $latest = $this->importRuns->findLatest($type);
        $success = $this->importRuns->findLatestSuccessful($type);
        $successAt = self::at($success) ?? $this->evShareRows->latestFetchedAt();
        $lastRunOk = null === $latest ? null : ImportStatus::Failed !== $latest->status;
        $age = null === $successAt ? null : $this->time->now()->getTimestamp() - $successAt->getTimestamp();
        $level = match (true) {
            null === $successAt => 'unknown',
            false === $lastRunOk, null === $age, $age > ($this->evShareMaxAgeDays * 86_400) => 'red',
            default => 'green',
        };

        return [
            'key' => $source->statusKey(),
            'label' => $source->statusLabel(),
            'level' => $level,
            'lastSuccessAt' => null === $successAt ? null : $this->time->format($successAt),
            'lastRunAt' => null === $latest ? null : $this->time->format(self::at($latest) ?? $latest->startedAt),
            'lastRunOk' => $lastRunOk,
            'dataUntil' => null,
        ];
    }

    /**
     * A checked-in or server-built reference file is usable even when no ImportRun was recorded for it.
     *
     * @return array{key: string, label: string, level: string, lastSuccessAt: ?string, lastRunAt: ?string, lastRunOk: ?bool, dataUntil: ?string}
     */
    private function referenceYear(SourceDescriptor $source): array
    {
        $generatedAt = $this->referenceYears->latestGeneratedAt();

        return [
            'key' => $source->statusKey(),
            'label' => $source->statusLabel(),
            'level' => null === $generatedAt ? 'unknown' : 'green',
            'lastSuccessAt' => null === $generatedAt ? null : $this->time->format($generatedAt),
            'lastRunAt' => null === $generatedAt ? null : $this->time->format($generatedAt),
            'lastRunOk' => null,
            'dataUntil' => null,
        ];
    }

    /**
     * @return array{key: string, label: string, level: string, lastSuccessAt: ?string, lastRunAt: ?string, lastRunOk: ?bool, dataUntil: ?string}
     */
    private function prices(SourceDescriptor $source, Place $place): array
    {
        $fetchedAt = $this->gridSignals->findLatestFetchedAt($place);
        $until = $this->gridSignals->findLatestPriceTimestamp($place);
        [$tomorrowFrom, $tomorrowTo] = $this->time->dayRange($this->time->today()->modify('+1 day'));
        $missingTomorrow =
            (int) $this->time->now()->format('G') >= $this->priceStaleHour
            && !$this->gridSignals->hasPriceBetween($place, $tomorrowFrom, $tomorrowTo);

        return [
            'key' => $source->statusKey(),
            'label' => $source->statusLabel(),
            'level' => match (true) {
                null === $fetchedAt => 'unknown',
                $missingTomorrow => 'red',
                default => 'green',
            },
            'lastSuccessAt' => null === $fetchedAt ? null : $this->time->format($fetchedAt),
            'lastRunAt' => null === $fetchedAt ? null : $this->time->format($fetchedAt),
            'lastRunOk' => null,
            'dataUntil' => null === $until ? null : $this->time->format($until),
        ];
    }

    private static function at(?ImportRun $run): ?DateTimeImmutable
    {
        return $run?->finishedAt ?? $run?->startedAt;
    }
}
