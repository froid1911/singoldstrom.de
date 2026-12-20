<?php

declare(strict_types=1);

namespace App\Import;

use App\Entity\ImportRun;
use App\Enum\ImportStatus;
use App\Enum\ImportType;
use App\Repository\ImportRunRepository;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Clock\ClockInterface;
use Throwable;

/**
 * Replaces all per-postal-code MaStR aggregates with the posted nationwide snapshot (NDJSON of app:mastr:aggregate):
 * one meta line, then one line per postal code. Lines are processed as a stream, so the 83 MB snapshot never has to
 * be decoded into one huge array. Large snapshots can be split into chunks: chunk 0 replaces the table, the last
 * chunk records the successful import.
 */
final readonly class GermanyAggregateImporter
{
    public function __construct(
        private GermanyAggregateStore $store,
        private ImportRunRepository $importRuns,
        private EventDispatcherInterface $dispatcher,
        private ClockInterface $clock,
    ) {}

    public function importFile(string $file): ImportRun
    {
        $handle = is_file($file) ? fopen($file, 'rb') : false;

        try {
            return $this->importHandle($handle, 0, 1, null);
        } finally {
            if (false !== $handle) {
                fclose($handle);
            }
        }
    }

    /**
     * @param string $body raw request body (NDJSON, optionally gzip-compressed)
     *
     * @return array{status: string, rowCount: int, message: string}
     */
    public function importRaw(string $body, bool $gzip, int $chunk = 0, int $chunks = 1, ?int $total = null): array
    {
        $handle = BodyStream::open($body, $gzip);

        try {
            return self::result($this->importHandle($handle, $chunk, $chunks, $total), $chunk, $chunks);
        } finally {
            if (false !== $handle) {
                fclose($handle);
            }
        }
    }

    /**
     * @param resource|false $handle
     */
    private function importHandle($handle, int $chunk, int $chunks, ?int $total): ImportRun
    {
        $isLast = ($chunk + 1) >= $chunks;
        $run = new ImportRun(ImportType::MASTR, $this->clock->now());
        if ($isLast) {
            $this->importRuns->save($run);
        }

        try {
            if (false === $handle || $chunk < 0 || $chunks < 1 || $chunk >= $chunks) {
                throw new ImportRejectedException('Cannot read the snapshot or invalid chunk parameters.');
            }
            $count = $this->store->store($handle, 0 === $chunk, $this->clock->now()->format('Y-m-d H:i:s'), $isLast);
            if (0 === $count && $isLast && $chunks > 1) {
                throw new ImportRejectedException('Chunk contained no postal code entries.');
            }
            if ($isLast) {
                $rows = $total ?? $count;
                $run->succeed($rows, $this->clock->now(), sprintf('%d postal code aggregates', $rows));
            }
        } catch (Throwable $exception) {
            $run->fail($exception->getMessage(), $this->clock->now());
            $this->importRuns->save($run);
            // The workflow stops after a failed chunk, so no later chunk will clear partial caches or report the
            // failure: do both now, whichever chunk failed
            $this->store->clearDerived();
            $this->dispatcher->dispatch(new ImportFinishedEvent($run));

            return $run;
        }

        if ($isLast) {
            $this->importRuns->save($run);
            $this->dispatcher->dispatch(new ImportFinishedEvent($run));
        }

        return $run;
    }

    /**
     * @return array{status: string, rowCount: int, message: string}
     */
    private static function result(ImportRun $run, int $chunk, int $chunks): array
    {
        if (ImportStatus::Running === $run->status) {
            return [
                'status' => 'success',
                'rowCount' => $run->rowCount,
                'message' => sprintf('chunk %d/%d', $chunk + 1, $chunks),
            ];
        }

        return [
            'status' => $run->status->value,
            'rowCount' => $run->rowCount,
            'message' => (string) $run->message,
        ];
    }
}
