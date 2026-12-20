<?php

declare(strict_types=1);

namespace App\Import;

/**
 * Streams the NDJSON written by app:charging:extract --all (meta line, then one station per line) into the
 * NationalChargingImporter in manageable chunks (used by the dev fixtures).
 */
final readonly class NationalChargingNdjsonImporter
{
    public function __construct(
        private NationalChargingImporter $importer,
    ) {}

    public function importFile(string $file, int $chunkSize = 5000): void
    {
        $total = max(0, self::countLines($file) - 1);
        $handle = $total > 0 ? fopen($file, 'rb') : false;
        if (false === $handle) {
            return;
        }
        $chunks = max(1, (int) ceil($total / $chunkSize));
        try {
            fgets($handle); // meta line
            $index = 0;
            $stations = [];
            while (false !== ($line = fgets($handle))) {
                $row = json_decode($line, true);
                if (!is_array($row)) {
                    continue;
                }
                $stations[] = $row;
                if (count($stations) >= $chunkSize) {
                    $this->importChunk($stations, $index, $chunks, $total);
                    ++$index;
                    $stations = [];
                }
            }
            if ([] !== $stations) {
                $this->importChunk($stations, $index, $chunks, $total);
            }
        } finally {
            fclose($handle);
        }
    }

    private static function countLines(string $file): int
    {
        $handle = is_file($file) ? fopen($file, 'rb') : false;
        if (false === $handle) {
            return 0;
        }
        $count = 0;
        while (false !== fgets($handle)) {
            ++$count;
        }
        fclose($handle);

        return $count;
    }

    /**
     * @param list<array<array-key, mixed>> $stations
     */
    private function importChunk(array $stations, int $chunk, int $chunks, int $total): void
    {
        $this->importer->import([
            'meta' => ['chunk' => $chunk, 'chunks' => $chunks, 'total' => $total],
            'stations' => $stations,
        ]);
    }
}
