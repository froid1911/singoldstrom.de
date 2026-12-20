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
        private EvShareRepository $evShareRows,
        private ReferenceYearFiles $referenceYears,
        private LocalTime $time,
        #[Autowire('%app.monitoring.max_cron_age_minutes%')]
        private int $maxCronAgeMinutes,
        #[Autowire('%app.status.cron_warn_minutes%')]
        private int $cronWarnMinutes,
        #[Autowire('%app.status.import_warn_days%')]
        private int $importWarnDays,
        #[Autowire('%app.status.weather_warn_minutes%')]
        private int $weatherWarnMinutes,
        #[Autowire('%app.status.weather_error_minutes%')]
        private int $weatherErrorMinutes,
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
        $day = 86_400;

        return [
            $this->import(
                'mastr',
                'Anlagen (Marktstammdatenregister)',
                ImportType::Mastr,
                $this->importWarnDays * $day,
                DataHealth::MAX_IMPORT_AGE_DAYS * $day,
                true,
                $place,
                true,
            ),
            $this->import(
                'charging',
                'Ladesäulen (Ladesäulenregister)',
                ImportType::Charging,
                $this->importWarnDays * $day,
                DataHealth::MAX_IMPORT_AGE_DAYS * $day,
                true,
                $place,
                true,
            ),
            $this->import(
                'irradiance',
                'Einstrahlung (Open-Meteo)',
                ImportType::Irradiance,
                $this->cronWarnMinutes * 60,
                $this->maxCronAgeMinutes * 60,
                false,
                $place,
            ),
            $this->import(
                'weather',
                'Temperatur (Open-Meteo)',
                ImportType::Weather,
                $this->weatherWarnMinutes * 60,
                $this->weatherErrorMinutes * 60,
                false,
                $place,
            ),
            $this->prices($place),
            $this->evShare(),
            $this->referenceYear(),
        ];
    }

    /**
     * @return array{key: string, label: string, level: string, lastSuccessAt: ?string, lastRunAt: ?string, lastRunOk: ?bool, dataUntil: ?string}
     */
    private function evShare(): array
    {
        $latest = $this->importRuns->findLatest(ImportType::EvShare);
        $success = $this->importRuns->findLatestSuccessful(ImportType::EvShare);
        $successAt = self::at($success) ?? $this->evShareRows->latestFetchedAt();
        $lastRunOk = null === $latest ? null : ImportStatus::Failed !== $latest->status;
        $age = null === $successAt ? null : $this->time->now()->getTimestamp() - $successAt->getTimestamp();
        $level = match (true) {
            null === $successAt => 'unknown',
            false === $lastRunOk, null === $age, $age > ($this->evShareMaxAgeDays * 86_400) => 'red',
            default => 'green',
        };

        return [
            'key' => 'evShare',
            'label' => 'E-Auto-Anteil (Kraftfahrt-Bundesamt)',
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
    private function referenceYear(): array
    {
        $generatedAt = $this->referenceYears->latestGeneratedAt();

        return [
            'key' => 'referenceYear',
            'label' => 'Referenzjahr für den Jahresrückblick (Open-Meteo-Archiv)',
            'level' => null === $generatedAt ? 'unknown' : 'green',
            'lastSuccessAt' => null === $generatedAt ? null : $this->time->format($generatedAt),
            'lastRunAt' => null === $generatedAt ? null : $this->time->format($generatedAt),
            'lastRunOk' => null,
            'dataUntil' => null,
        ];
    }

    /**
     * @param bool $failureIsRed imports: a failed last run is an outage; the 15-minute cron: only a warning while the
     *                           last success is recent
     *
     * @return array{key: string, label: string, level: string, lastSuccessAt: ?string, lastRunAt: ?string, lastRunOk: ?bool, dataUntil: ?string}
     */
    private function import(
        string $key,
        string $label,
        ImportType $type,
        ?int $warnAfter,
        int $redAfter,
        bool $failureIsRed,
        ?Place $place = null,
        bool $nationwide = false,
    ): array {
        $latest = $nationwide && null !== $place
            ? $this->importRuns->findLatestForPlace($type, $place)
            : $this->importRuns->findLatest($type, $place);
        $success = $nationwide && null !== $place
            ? $this->importRuns->findLatestSuccessfulForPlace($type, $place)
            : $this->importRuns->findLatestSuccessful($type, $place);
        $successAt = self::at($success);
        $lastRunOk = null === $latest ? null : ImportStatus::Failed !== $latest->status;
        $age = null === $successAt ? null : $this->time->now()->getTimestamp() - $successAt->getTimestamp();

        $level = match (true) {
            null === $latest => 'unknown',
            false === $lastRunOk && $failureIsRed, null === $age, $age > $redAfter => 'red',
            false === $lastRunOk, null !== $warnAfter && $age > $warnAfter => 'yellow',
            default => 'green',
        };

        return [
            'key' => $key,
            'label' => $label,
            'level' => $level,
            'lastSuccessAt' => null === $successAt ? null : $this->time->format($successAt),
            'lastRunAt' => null === $latest ? null : $this->time->format(self::at($latest) ?? $latest->startedAt),
            'lastRunOk' => $lastRunOk,
            'dataUntil' => null,
        ];
    }

    /**
     * @return array{key: string, label: string, level: string, lastSuccessAt: ?string, lastRunAt: ?string, lastRunOk: ?bool, dataUntil: ?string}
     */
    private function prices(Place $place): array
    {
        $fetchedAt = $this->gridSignals->findLatestFetchedAt($place);
        $until = $this->gridSignals->findLatestPriceTimestamp($place);
        [$tomorrowFrom, $tomorrowTo] = $this->time->dayRange($this->time->today()->modify('+1 day'));
        $missingTomorrow =
            (int) $this->time->now()->format('G') >= $this->priceStaleHour
            && !$this->gridSignals->hasPriceBetween($place, $tomorrowFrom, $tomorrowTo);

        return [
            'key' => 'prices',
            'label' => 'Strompreise und Erneuerbaren-Anteil (Energy-Charts)',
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
