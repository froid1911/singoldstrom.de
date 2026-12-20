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
     * @param resource $handle
     */
    public function store($handle, bool $replace, string $now): int
    {
        $count = 0;
        $this->entityManager
            ->getConnection()
            ->transactional(static function (Connection $connection) use ($handle, $replace, $now, &$count): void {
                match ($replace) {
                    true => self::clearAggregates($connection),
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

        return $count;
    }

    private static function clearAggregates(Connection $connection): void
    {
        $connection->executeStatement('DELETE FROM place_aggregate');
        $connection->executeStatement('DELETE FROM region_aggregate');
        // Aggregate places materialise buckets from place_aggregate on demand. Drop those buckets and derived PV
        // rows so the next visit rebuilds them from the new snapshot; keep the default place and places with their
        // own imported PV units untouched.
        foreach (['orientation_bucket', 'generation_estimate', 'daily_generation'] as $table) {
            $connection->executeStatement(sprintf(
                'DELETE t FROM %s t '
                . 'INNER JOIN place p ON p.id = t.place_id '
                . 'LEFT JOIN pv_unit u ON u.place_id = p.id '
                . 'WHERE p.is_default = 0 AND u.id IS NULL',
                $table,
            ));
        }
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
