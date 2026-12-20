<?php

declare(strict_types=1);

namespace App\Wind;

use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportStatus;
use App\Enum\ImportType;
use App\Import\ImportFinishedEvent;
use App\Repository\ImportRunRepository;
use App\Repository\WindHourRepository;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/**
 * Fetches the hourly wind forecast for one place at most once per interval and stores it for the wind estimate.
 */
final readonly class WindForecastUpdater
{
    private const int RUNNING_GRACE_SECONDS = 300;

    public function __construct(
        private WindForecastClient $client,
        private WindHourRepository $rows,
        private ImportRunRepository $importRuns,
        private EventDispatcherInterface $dispatcher,
        private ClockInterface $clock,
        #[Autowire('%app.wind.interval_minutes%')]
        private int $intervalMinutes,
        #[Autowire('%app.wind.retention_days%')]
        private int $retentionDays,
    ) {}

    /**
     * @return ImportRun|null null if the last successful run is more recent than the interval
     */
    public function updateIfDue(Place $place): ?ImportRun
    {
        $now = $this->clock->now();
        $latest = $this->importRuns->findLatest(ImportType::WIND, $place);
        if (null !== $latest) {
            $age = $now->getTimestamp() - ($latest->finishedAt ?? $latest->startedAt)->getTimestamp();
            // Another request or the cron is fetching right now; a run older than the grace period was abandoned
            if (ImportStatus::Running === $latest->status) {
                if ($age < self::RUNNING_GRACE_SECONDS) {
                    return null;
                }
            } elseif ($age < ($this->intervalMinutes * 60)) {
                // Success or failure within the interval: also back off while Open-Meteo is failing
                return null;
            }
        }

        $run = new ImportRun(ImportType::WIND, $now, $place);
        $this->importRuns->save($run);
        try {
            $speeds = $this->client->forecast($place->latitude, $place->longitude);
            $written = $this->rows->upsert($place, $speeds, $now);
            $this->rows->purgeBefore($now->modify(sprintf('-%d days', $this->retentionDays)));
            $run->succeed($written, $this->clock->now(), sprintf('%d wind hours', $written));
        } catch (Throwable $exception) {
            // Database errors too: the run must never stay "running"
            $run->fail($exception->getMessage(), $this->clock->now());
        }
        $this->importRuns->save($run);
        $this->dispatcher->dispatch(new ImportFinishedEvent($run));

        return $run;
    }
}
