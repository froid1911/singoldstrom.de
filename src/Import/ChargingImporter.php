<?php

declare(strict_types=1);

namespace App\Import;

use App\Charging\ChargingStationRecord;
use App\Entity\ChargingStation;
use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportType;
use App\Mastr\InvalidRecordException;
use App\Repository\ChargingStationRepository;
use App\Repository\ImportRunRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Clock\ClockInterface;

/**
 * Replaces the charging stations with the posted snapshot (upsert by external id, remove missing).
 */
final readonly class ChargingImporter
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ChargingStationRepository $stations,
        private ImportRunRepository $importRuns,
        private EntitySynchronizer $synchronizer,
        private EventDispatcherInterface $dispatcher,
        private ClockInterface $clock,
    ) {}

    /**
     * @param array<array-key, mixed> $payload
     */
    public function import(array $payload, Place $place): ImportRun
    {
        $run = new ImportRun(ImportType::CHARGING, $this->clock->now(), $place);
        $this->importRuns->save($run);

        try {
            PayloadPlace::assert($payload, $place);
            $records = $this->parse($payload);
            $now = $this->clock->now();
            $this->entityManager->wrapInTransaction(function () use ($records, $now, $place): void {
                $this->synchronizer->sync(
                    $this->stations->findAllIndexedById($place),
                    $records,
                    static fn(ChargingStationRecord $record): ChargingStation => ChargingStation::fromRecord(
                        $record,
                        $now,
                        $place,
                    ),
                    static function (ChargingStation $station, ChargingStationRecord $record) use ($now): void {
                        $station->apply($record, $now);
                    },
                );
            });
            $run->succeed(count($records), $this->clock->now(), sprintf('%d charging stations', count($records)));
        } catch (ImportRejectedException $exception) {
            $run->fail($exception->getMessage(), $this->clock->now());
        }

        $this->importRuns->save($run);
        $this->dispatcher->dispatch(new ImportFinishedEvent($run));

        return $run;
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @return array<string, ChargingStationRecord>
     */
    private function parse(array $payload): array
    {
        $rows = $payload['stations'] ?? null;
        if (!is_array($rows) || [] === $rows) {
            throw new ImportRejectedException('Payload must contain a non-empty "stations" list.');
        }

        $records = [];
        try {
            foreach ($rows as $row) {
                $record = ChargingStationRecord::fromArray(is_array($row) ? $row : []);
                $records[$record->externalId] = $record;
            }
        } catch (InvalidRecordException $exception) {
            throw new ImportRejectedException('Invalid record: ' . $exception->getMessage(), previous: $exception);
        }

        return $records;
    }
}
