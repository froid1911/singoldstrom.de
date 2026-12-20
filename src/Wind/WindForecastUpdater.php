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
            $at = $latest->finishedAt ?? $latest->startedAt;
            $recent = ($now->getTimestamp() - $at->getTimestamp()) < ($this->intervalMinutes * 60);
            if (ImportStatus::Failed === $latest->status && $recent) {
                return null;
            }
            if (ImportStatus::Success === $latest->status && $recent) {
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
