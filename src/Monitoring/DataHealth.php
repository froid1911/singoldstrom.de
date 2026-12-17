<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Enum\ImportStatus;
use App\Enum\ImportType;
use App\Repository\ImportRunRepository;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Decides whether the dashboard shows "Daten veraltet": a failed last import, a cron that has not
 * run for too long, or MaStR/charging data older than two weeks.
 */
final readonly class DataHealth
{
    private const int MAX_IMPORT_AGE_DAYS = 14;

    public function __construct(
        private ImportRunRepository $importRuns,
        private ClockInterface $clock,
        #[Autowire('%app.monitoring.max_cron_age_minutes%')]
        private int $maxCronAgeMinutes,
    ) {}

    /**
     * @return list<string> human-readable German reasons, empty if everything is fine
     */
    public function problems(): array
    {
        $problems = [];
        $now = $this->clock->now()->getTimestamp();

        $irradiance = $this->importRuns->findLatestSuccessful(ImportType::Irradiance);
        $irradianceAt = $irradiance?->finishedAt ?? $irradiance?->startedAt;
        if (null === $irradianceAt || ($now - $irradianceAt->getTimestamp()) > ($this->maxCronAgeMinutes * 60)) {
            $problems[] =
                'Die Einstrahlung wurde seit über ' . $this->maxCronAgeMinutes . ' Minuten nicht aktualisiert.';
        }

        return [
            ...$problems,
            ...$this->importProblems(ImportType::Mastr, 'Anlagendaten', $now),
            ...$this->importProblems(ImportType::Charging, 'Ladesäulendaten', $now),
        ];
    }

    /**
     * @return list<string>
     */
    private function importProblems(ImportType $type, string $label, int $now): array
    {
        $latest = $this->importRuns->findLatest($type);
        if (null === $latest) {
            return [];
        }
        if (ImportStatus::Failed === $latest->status) {
            return ['Der letzte Import der ' . $label . ' ist fehlgeschlagen.'];
        }

        $success = $this->importRuns->findLatestSuccessful($type);
        $at = $success?->finishedAt ?? $success?->startedAt;
        if (null !== $at && ($now - $at->getTimestamp()) > (self::MAX_IMPORT_AGE_DAYS * 86_400)) {
            return ['Die ' . $label . ' sind älter als ' . self::MAX_IMPORT_AGE_DAYS . ' Tage.'];
        }

        return [];
    }
}
