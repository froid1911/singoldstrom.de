<?php

declare(strict_types=1);

namespace App\Import;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Stores the per-postal-code aggregate rows of an NDJSON snapshot (meta line, then one line per postal code).
 */
final readonly class GermanyAggregateStore
{
    private const int BATCH = 200;

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * Drops what was materialised from place_aggregate (region totals, buckets and estimates of aggregate places),
     * so nothing built from a partial snapshot outlives a failed chunk.
     */
    public function clearDerived(): void
    {
        GermanyAggregateCacheCleaner::clearDerived($this->entityManager->getConnection());
    }

    /**
     * @param resource $handle
     */
    public function store($handle, bool $replace, string $now, bool $isLast = true): int
    {
        $count = 0;
        $connection = $this->entityManager->getConnection();
        $connection->transactional(static function (Connection $connection) use (
            $handle,
            $replace,
            $now,
            &$count,
        ): void {
            match ($replace) {
                true => GermanyAggregateCacheCleaner::clearAggregates($connection),
                false => null,
            };
            $rows = [];
            while (false !== ($line = fgets($handle))) {
                $row = self::parseLine($line);
                if (null === $row) {
                    continue;
                }
                $rows[] = [$row[0], $row[1], $now];
                ++$count;
                if (count($rows) >= self::BATCH) {
                    self::flush($connection, $rows);
                    $rows = [];
                }
            }
            if ([] !== $rows) {
                self::flush($connection, $rows);
            }
        });
        if ($isLast) {
            GermanyAggregateCacheCleaner::clearDerived($connection);
        }

        return $count;
    }

    /**
     * @return array{0: string, 1: string}|null [plz, data json] or null for the meta line
     */
    private static function parseLine(string $line): ?array
    {
        $line = trim($line);
        if ('' === $line) {
            return null;
        }
        $row = json_decode($line, true);
        if (!is_array($row)) {
            throw new ImportRejectedException('Invalid JSON line in aggregate snapshot.');
        }
        if (!array_key_exists('plz', $row)) {
            return null; // meta line
        }
        $plz = is_string($row['plz']) || is_int($row['plz']) ? (string) $row['plz'] : '';
        $data = $row['data'] ?? null;
        if (1 !== preg_match('/^\d{5}$/', $plz) || !is_array($data)) {
            throw new ImportRejectedException('Invalid postal code entry: ' . $plz);
        }
        $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);

        return [$plz, $json];
    }

    /**
     * @param list<array{0: string, 1: string, 2: string}> $rows
     */
    private static function flush(Connection $connection, array $rows): void
    {
        $placeholders = implode(', ', array_fill(0, count($rows), '(?, ?, ?)'));
        $params = [];
        foreach ($rows as $row) {
            array_push($params, $row[0], $row[1], $row[2]);
        }
        $connection->executeStatement(
            'INSERT INTO place_aggregate (plz, data, imported_at) VALUES ' . $placeholders,
            $params,
        );
    }
}
