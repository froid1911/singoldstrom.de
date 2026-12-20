<?php

declare(strict_types=1);

namespace App\Import;

use App\Charging\ChargingStationRecord;
use App\Entity\ImportRun;
use App\Enum\ImportType;
use App\Mastr\InvalidRecordException;
use App\Repository\ImportRunRepository;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Clock\ClockInterface;

/**
 * Imports all public charging stations of Germany in chunks (the nationwide register has ~120,000 rows).
 * The first chunk (chunk 0) replaces the table; the last chunk records the successful import run.
 */
final readonly class NationalChargingImporter
{
    private const int MAX_CHUNK_ROWS = 25000;

    public function __construct(
        private NationalChargingStore $store,
        private ImportRunRepository $importRuns,
        private EventDispatcherInterface $dispatcher,
        private ClockInterface $clock,
    ) {}

    /**
     * @param array<array-key, mixed> $payload
     *
     * @return array{status: string, rowCount: int, message: string}
     */
    public function import(array $payload): array
    {
        try {
            [$chunk, $chunks, $total] = self::chunkInfo($payload);
            $records = self::parse($payload);
            if (0 === $chunk) {
                $this->store->replace();
            }
            $this->store->insert($records, $this->clock->now()->format('Y-m-d H:i:s'));
        } catch (ImportRejectedException $exception) {
            $this->recordFailure($exception->getMessage());

            return ['status' => 'failed', 'rowCount' => 0, 'message' => $exception->getMessage()];
        }

        $message = sprintf('chunk %d/%d: %d stations', $chunk + 1, $chunks, count($records));
        if (($chunk + 1) >= $chunks) {
            $this->recordSuccess($total, sprintf('%d charging stations', $total));
        }

        return ['status' => 'success', 'rowCount' => count($records), 'message' => $message];
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @return array{0: int, 1: int, 2: int} chunk index, chunk count, total rows
     */
    private static function chunkInfo(array $payload): array
    {
        $meta = $payload['meta'] ?? null;
        if (!is_array($meta)) {
            throw new ImportRejectedException('Payload must contain "meta".');
        }
        $chunk = $meta['chunk'] ?? 0;
        $chunks = $meta['chunks'] ?? 1;
        $total = $meta['total'] ?? null;
        if (
            !is_int($chunk)
            || !is_int($chunks)
            || !is_int($total)
            || $chunk < 0
            || $chunks < 1
            || $chunk >= $chunks
            || $total < 0
        ) {
            throw new ImportRejectedException('Payload "meta" needs chunk, chunks and total.');
        }

        return [$chunk, $chunks, $total];
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @return list<ChargingStationRecord>
     */
    private static function parse(array $payload): array
    {
        $rows = $payload['stations'] ?? null;
        if (!is_array($rows) || [] === $rows || count($rows) > self::MAX_CHUNK_ROWS) {
            throw new ImportRejectedException(sprintf('Chunk must contain 1 to %d stations.', self::MAX_CHUNK_ROWS));
        }
        try {
            $records = [];
            foreach ($rows as $row) {
                $record = ChargingStationRecord::fromArray(is_array($row) ? $row : []);
                $records[$record->externalId] = $record;
            }

            return array_values($records);
        } catch (InvalidRecordException $exception) {
            throw new ImportRejectedException('Invalid record: ' . $exception->getMessage(), previous: $exception);
        }
    }

    private function recordFailure(string $message): void
    {
        $run = new ImportRun(ImportType::CHARGING, $this->clock->now());
        $run->fail($message, $this->clock->now());
        $this->saveRun($run);
    }

    private function recordSuccess(int $total, string $message): void
    {
        $run = new ImportRun(ImportType::CHARGING, $this->clock->now());
        $run->succeed($total, $this->clock->now(), $message);
        $this->saveRun($run);
    }

    private function saveRun(ImportRun $run): void
    {
        $this->importRuns->save($run);
        $this->dispatcher->dispatch(new ImportFinishedEvent($run));
    }
}
