<?php

declare(strict_types=1);

namespace App\Import;

use App\Entity\ImportRun;
use App\Entity\PvUnit;
use App\Entity\StorageUnit;
use App\Enum\ImportStatus;
use App\Enum\ImportType;
use App\Mastr\InvalidRecordException;
use App\Mastr\PvUnitRecord;
use App\Mastr\StorageUnitRecord;
use App\Repository\ImportRunRepository;
use App\Repository\PvUnitRepository;
use App\Repository\StorageUnitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Upserts the filtered MaStR data by MaStR number. Units missing from the payload are removed.
 * Aborts when the operating capacity deviates too much from the last import.
 */
final readonly class MastrImporter
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PvUnitRepository $pvUnits,
        private StorageUnitRepository $storageUnits,
        private ImportRunRepository $importRuns,
        private EventDispatcherInterface $dispatcher,
        private EntitySynchronizer $synchronizer,
        private ClockInterface $clock,
        #[Autowire('%app.mastr.max_deviation%')]
        private float $maxDeviation,
    ) {}

    /**
     * @param array<array-key, mixed> $payload
     */
    public function import(array $payload, bool $skipPlausibilityCheck = false): ImportRun
    {
        $run = new ImportRun(ImportType::Mastr, $this->clock->now());
        $this->importRuns->save($run);

        try {
            [$pvRecords, $storageRecords] = $this->parse($payload);
            $newKwp = array_sum(array_map(static fn(PvUnitRecord $record): float => $record->status->counts()
                ? $record->grossKwp
                : 0.0, $pvRecords));
            if (!$skipPlausibilityCheck) {
                $this->checkPlausibility($newKwp);
            }

            $this->store($pvRecords, $storageRecords);

            $run->succeed(
                count($pvRecords) + count($storageRecords),
                $this->clock->now(),
                sprintf(
                    '%d PV units (%.1f kWp operating), %d storage units',
                    count($pvRecords),
                    $newKwp,
                    count($storageRecords),
                ),
            );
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
     * @return array{list<PvUnitRecord>, list<StorageUnitRecord>}
     */
    private function parse(array $payload): array
    {
        $pvRows = $payload['pvUnits'] ?? null;
        $storageRows = $payload['storageUnits'] ?? [];
        if (!is_array($pvRows) || [] === $pvRows || !is_array($storageRows)) {
            throw new ImportRejectedException('Payload must contain a non-empty "pvUnits" list.');
        }

        try {
            $pv = [];
            foreach ($pvRows as $row) {
                $pv[] = PvUnitRecord::fromArray(is_array($row) ? $row : []);
            }
            $storage = [];
            foreach ($storageRows as $row) {
                $storage[] = StorageUnitRecord::fromArray(is_array($row) ? $row : []);
            }
        } catch (InvalidRecordException $exception) {
            throw new ImportRejectedException('Invalid record: ' . $exception->getMessage(), previous: $exception);
        }

        return [$pv, $storage];
    }

    private function checkPlausibility(float $newKwp): void
    {
        $lastSuccess = $this->importRuns->findLatestSuccessful(ImportType::Mastr);
        $currentKwp = $this->pvUnits->sumOperatingKwp();
        if (null === $lastSuccess || $currentKwp <= 0.0) {
            return;
        }

        $deviation = abs($newKwp - $currentKwp) / $currentKwp;
        if ($deviation > $this->maxDeviation) {
            throw new ImportRejectedException(sprintf(
                'Plausibility check failed: operating capacity changes from %.1f kWp to %.1f kWp (%.0f %%, allowed %.0f %%).',
                $currentKwp,
                $newKwp,
                $deviation * 100,
                $this->maxDeviation * 100,
            ));
        }
    }

    /**
     * @param list<PvUnitRecord> $pvRecords
     * @param list<StorageUnitRecord> $storageRecords
     */
    private function store(array $pvRecords, array $storageRecords): void
    {
        $now = $this->clock->now();
        $this->entityManager->wrapInTransaction(function () use ($pvRecords, $storageRecords, $now): void {
            $this->synchronizer->sync(
                $this->pvUnits->findAllIndexedByNumber(),
                array_column(array_map(static fn(PvUnitRecord $r): array => [$r->mastrNumber, $r], $pvRecords), 1, 0),
                static fn(PvUnitRecord $record): PvUnit => PvUnit::fromRecord($record, $now),
                static function (PvUnit $unit, PvUnitRecord $record) use ($now): void {
                    $unit->apply($record, $now);
                },
            );
            $this->synchronizer->sync(
                $this->storageUnits->findAllIndexedByNumber(),
                array_column(
                    array_map(static fn(StorageUnitRecord $r): array => [$r->mastrNumber, $r], $storageRecords),
                    1,
                    0,
                ),
                static fn(StorageUnitRecord $record): StorageUnit => StorageUnit::fromRecord($record, $now),
                static function (StorageUnit $unit, StorageUnitRecord $record) use ($now): void {
                    $unit->apply($record, $now);
                },
            );
        });
    }

    public static function isSuccess(ImportRun $run): bool
    {
        return ImportStatus::Success === $run->status;
    }
}
