<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Api\LocalTime;
use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportStatus;
use App\Repository\GridSignalRepository;
use App\Repository\ImportRunRepository;
use App\Source\SourceDescriptor;
use App\Source\SourceHealthKind;
use App\Source\SourceRegistry;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Decides whether the dashboard shows "Daten veraltet". Source coverage and labels come from the SourceRegistry;
 * only the configured threshold groups remain in one place here.
 */
final readonly class DataHealth
{
    public const int MAX_IMPORT_AGE_DAYS = 14;

    public function __construct(
        private ImportRunRepository $importRuns,
        private ClockInterface $clock,
        private SourceRegistry $sources,
        #[Autowire('%app.monitoring.max_cron_age_minutes%')]
        private int $maxCronAgeMinutes,
        private GridSignalRepository $gridSignals,
        private LocalTime $time,
        #[Autowire('%app.ev_share.max_age_days%')]
        private int $evShareMaxAgeDays,
        #[Autowire('%app.best_times.stale_hour%')]
        private int $priceStaleHour,
    ) {}

    /**
     * @return list<string> human-readable German reasons, empty if everything is fine
     */
    public function problems(Place $place): array
    {
        $problems = [];
        $now = $this->clock->now()->getTimestamp();

        return $problems;
    }

    /**
     * @return list<string>
     */
    private function irradianceProblems(SourceDescriptor $source, Place $place, int $now): array
    {
        $type = $source->importType ?? throw new \LogicException('Irradiance health source needs an import type.');
        $irradiance = $this->importRuns->findLatestSuccessful($type, $place);
        $irradianceAt = $irradiance?->finishedAt ?? $irradiance?->startedAt;
        if (
            ($place->isDefault || null !== $irradiance)
            && (null === $irradianceAt || ($now - $irradianceAt->getTimestamp()) > ($this->maxCronAgeMinutes * 60))
        ) {
            return [];
        }

        [$tomorrowFrom, $tomorrowTo] = $this->time->dayRange($this->time->today()->modify('+1 day'));
        $hasSignals = null !== $this->gridSignals->findLatestFetchedAt($place);
        if (
            !($place->isDefault || $hasSignals)
            || (int) $this->time->now()->format('G') < $this->priceStaleHour
            || $this->gridSignals->hasPriceBetween($place, $tomorrowFrom, $tomorrowTo)
        ) {
            return [];
        }

        return ['Die Strompreise für morgen fehlen.'];
    }

    /**
     * @return list<string>
     */
    private function importProblems(
        ImportType $type,
        string $label,
        int $now,
        int $maxAgeDays = self::MAX_IMPORT_AGE_DAYS,
        ?Place $place = null,
    ): array {
        $latest = null === $place
            ? $this->importRuns->findLatest($type)
            : $this->importRuns->findLatestForPlace($type, $place);
        if (null === $latest) {
            return [];
        }
        if (ImportStatus::Failed === $latest->status) {
            return ['Der letzte Import der ' . $label . ' ist fehlgeschlagen.'];
        }

        $success = null === $place
            ? $this->importRuns->findLatestSuccessful($type)
            : $this->importRuns->findLatestSuccessfulForPlace($type, $place);
        $at = $success?->finishedAt ?? $success?->startedAt;
        if (null !== $at && ($now - $at->getTimestamp()) > ($maxAgeDays * 86_400)) {
            return ['Die ' . $label . ' sind älter als ' . $maxAgeDays . ' Tage.'];
        }

        return [];
    }
}
