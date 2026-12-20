<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Api\LocalTime;
use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportStatus;
use App\Repository\ImportRunRepository;
use App\Source\SourceDescriptor;
use App\Source\SourceFreshness;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Resolves the public freshness level of one ImportRun-backed source from its registry descriptor.
 */
final readonly class ImportStatusResolver
{
    public function __construct(
        private ImportRunRepository $importRuns,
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
    ) {}

    /**
     * @return array{key: string, label: string, level: string, lastSuccessAt: ?string, lastRunAt: ?string, lastRunOk: ?bool, dataUntil: ?string}
     */
    public function status(SourceDescriptor $source, ?Place $place = null): array
    {
        $type = $source->importType ?? throw new \LogicException('Import source needs an import type: ' . $source->key);
        $policy = $source->importPolicy ?? throw new \LogicException('Import source needs an import policy: '
        . $source->key);
        $day = 86_400;
        [$warnAfter, $redAfter] = match ($policy->freshness) {
            SourceFreshness::ImportDays => [
                $this->importWarnDays * $day,
                DataHealth::MAX_IMPORT_AGE_DAYS * $day,
            ],
            SourceFreshness::CronMinutes => [
                $this->cronWarnMinutes * 60,
                $this->maxCronAgeMinutes * 60,
            ],
            SourceFreshness::WeatherMinutes => [
                $this->weatherWarnMinutes * 60,
                $this->weatherErrorMinutes * 60,
            ],
        };
        $nationwide = $policy->nationwideFallback;
        $latest = $nationwide && null !== $place
            ? $this->importRuns->findLatestForPlace($type, $place, $policy->nationwideFirst)
            : $this->importRuns->findLatest($type, $place);
        $success = $nationwide && null !== $place
            ? $this->importRuns->findLatestSuccessfulForPlace($type, $place, $policy->nationwideFirst)
            : $this->importRuns->findLatestSuccessful($type, $place);
        $successAt = self::at($success);
        $lastRunOk = null === $latest ? null : ImportStatus::Failed !== $latest->status;
        $age = null === $successAt ? null : $this->time->now()->getTimestamp() - $successAt->getTimestamp();

        $level = match (true) {
            null === $latest => 'unknown',
            false === $lastRunOk && $policy->failureIsRed, null === $age, $age > $redAfter => 'red',
            false === $lastRunOk, $age > $warnAfter => 'yellow',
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

    private static function at(?ImportRun $run): ?\DateTimeImmutable
    {
        return $run->finishedAt ?? $run?->startedAt;
    }
}
