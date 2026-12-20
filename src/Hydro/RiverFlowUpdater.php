<?php

declare(strict_types=1);

namespace App\Hydro;

use App\Entity\ImportRun;
use App\Enum\ImportType;
use App\Import\ImportFinishedEvent;
use App\Place\PlaceResolver;
use App\Repository\ImportRunRepository;
use App\Repository\RiverFlowRepository;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/**
 * Runs inside the 15-minute irradiance cron, at most every interval: the discharge table of every configured gauge.
 * One failing gauge fails the run, the others are stored anyway.
 */
final readonly class RiverFlowUpdater
{
    public function __construct(
        private HndClient $client,
        private RiverFlowRepository $rows,
        private HydroConfig $config,
        private ImportRunRepository $importRuns,
        private EventDispatcherInterface $dispatcher,
        private ClockInterface $clock,
        #[Autowire('%app.hydro.interval_minutes%')]
        private int $intervalMinutes,
        #[Autowire('%app.hydro.retention_days%')]
        private int $retentionDays,
        private ?PlaceResolver $places = null,
        private ?DynamicGaugeFlowFetcher $dynamic = null,
    ) {}

    /**
     * @return ImportRun|null null if the last successful run is more recent than the interval
     */
    public function updateIfDue(): ?ImportRun
    {
        $now = $this->clock->now();
        $place = $this->places?->defaultPlace();
        $lastAt = $this->importRuns->findLatestSuccessful(ImportType::HYDRO, $place)?->finishedAt;
        if (null !== $lastAt && ($now->getTimestamp() - $lastAt->getTimestamp()) < ($this->intervalMinutes * 60)) {
            return null;
        }

        $run = new ImportRun(ImportType::HYDRO, $now, $place);
        $this->importRuns->save($run);
        $written = 0;
        $failed = [];
        foreach ($this->config->gaugeKeys() as $gauge) {
            try {
                $written += $this->rows->upsert($gauge, $this->client->fetch($this->config->url($gauge)));
            } catch (Throwable $exception) {
                // Database errors too: the run must never stay "running"
                $failed[] = $gauge . ': ' . $exception->getMessage();
            }
        }
        foreach ($this->dynamic?->fetch($now, $failed) ?? [] as $gauge => $flows) {
            try {
                $written += $this->rows->upsert($gauge, $flows);
            } catch (Throwable $exception) {
                $failed[] = $gauge . ': ' . $exception->getMessage();
            }
        }
        try {
            $this->rows->purgeBefore($now->modify(sprintf('-%d days', $this->retentionDays)));
        } catch (Throwable $exception) {
            $failed[] = 'purge: ' . $exception->getMessage();
        }

        if ([] === $failed) {
            $run->succeed($written, $this->clock->now(), sprintf('%d values', $written));
        } else {
            $run->fail(implode('; ', $failed), $this->clock->now());
        }
        $this->importRuns->save($run);
        $this->dispatcher->dispatch(new ImportFinishedEvent($run));

        return $run;
    }
}
