<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Api\LocalTime;
use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportStatus;
use App\Enum\ImportType;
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
        #[Autowire('%app.review.build_from_day%')]
        private int $buildFromDay,
        #[Autowire('%app.ev_share.max_age_days%')]
        private int $evShareMaxAgeDays,
        #[Autowire('%app.best_times.stale_hour%')]
        private int $priceStaleHour,
        private WindSourceStatus $windStatus,
        private PowerMixSourceStatus $powerMixStatus,
        private GridForecastSourceStatus $gridForecastStatus,
    ) {}

    /**
     * @return list<array{key: string, label: string, level: string, lastSuccessAt: ?string, lastRunAt: ?string, lastRunOk: ?bool, dataUntil: ?string, note?: ?string}>
     */
    public function sources(Place $place): array
    {
        $result = [];
        foreach ($this->sourceRegistry->statusSources() as $source) {
            $result[] = match ($source->statusKind) {
                SourceStatusKind::Import => $this->importStatus->status($source, $place),
                SourceStatusKind::Prices => $this->prices($source, $place),
                SourceStatusKind::Wind => $this->windStatus->status($source, $place),
                SourceStatusKind::PowerMix => $this->powerMixStatus->status($source),
                SourceStatusKind::GridForecast => $this->gridForecastStatus->status($source),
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
     * A checked-in or server-built reference file is usable even when no ImportRun was recorded for it. Last year's
     * file is due from the build day in January (ReferenceYearUpdater); yellow in January after that, red later.
     *
     * @return array{key: string, label: string, level: string, lastSuccessAt: ?string, lastRunAt: ?string, lastRunOk: ?bool, dataUntil: ?string}
     */
    private function referenceYear(SourceDescriptor $source): array
    {
        $today = $this->time->today();
        $year = (int) $today->format('Y');
        $january = 1 === (int) $today->format('n');
        $expected = $january && (int) $today->format('j') < $this->buildFromDay ? $year - 2 : $year - 1;
        $latest = $this->referenceYears->years()[0] ?? null;
        $generatedAt = $this->referenceYears->latestGeneratedAt();
        $latestRun = $this->importRuns->findLatest(ImportType::REFERENCE_YEAR);
        $success = $this->importRuns->findLatestSuccessful(ImportType::REFERENCE_YEAR);
        $successAt = self::at($success) ?? $generatedAt;
        $lastRunAt = match (true) {
            null !== $latestRun => $this->time->format(self::at($latestRun) ?? $latestRun->startedAt),
            null !== $generatedAt => $this->time->format($generatedAt),
            default => null,
        };

        return [
            'key' => $source->statusKey(),
            'label' => $source->statusLabel(),
            'level' => match (true) {
                null === $latest => 'unknown',
                $latest >= $expected => 'green',
                $january => 'yellow',
                default => 'red',
            },
            'lastSuccessAt' => null === $successAt ? null : $this->time->format($successAt),
            'lastRunAt' => $lastRunAt,
            'lastRunOk' => null === $latestRun ? null : ImportStatus::Failed !== $latestRun->status,
            'dataUntil' => null === $latest
                ? null
                : $this->time->format(new DateTimeImmutable(sprintf('%d-12-31 23:59:59', $latest), $this->time->zone)),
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
