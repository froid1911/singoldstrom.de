<?php

declare(strict_types=1);

namespace App\Place;

use App\Enum\PlaceKind;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Streams the per-postal-code aggregate rows of a region in bounded batches, so the 83 MB nationwide snapshot never
 * has to be loaded into memory at once.
 */
final readonly class RegionAggregateRows
{
    private const int CHUNK_SIZE = 500;

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * @return iterable<array<array-key, mixed>>
     */
    public function forRegion(RegionEntry $region): iterable
    {
        if (PlaceKind::Country === $region->kind) {
            yield from $this->countryRows();

            return;
        }
        $connection = $this->entityManager->getConnection();
        foreach (array_chunk($region->postalCodes, self::CHUNK_SIZE) as $chunk) {
            $placeholders = implode(', ', array_fill(0, count($chunk), '?'));
            $sql = 'SELECT data FROM place_aggregate WHERE plz IN (' . $placeholders . ') ORDER BY plz';
            foreach ($connection->iterateAssociative($sql, $chunk) as $row) {
                yield self::decode($row['data'] ?? null);
            }
        }
    }

    /**
     * All postal-code rows of the nationwide table in bounded batches (including codes missing from the directory).
     *
     * @return iterable<array<array-key, mixed>>
     */
    private function countryRows(): iterable
    {
        $connection = $this->entityManager->getConnection();
        $last = '';
        while (true) {
            $rows = $connection->fetchAllAssociative('SELECT plz, data FROM place_aggregate WHERE plz > ? ORDER BY plz LIMIT '
            . self::CHUNK_SIZE, [$last]);
            if ([] === $rows) {
                return;
            }
            foreach ($rows as $row) {
                $last = is_string($row['plz'] ?? null) ? $row['plz'] : $last;
                yield self::decode($row['data'] ?? null);
            }
            if (count($rows) < self::CHUNK_SIZE) {
                return;
            }
        }
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function decode(mixed $json): array
    {
        if (!is_string($json)) {
            return [];
        }
        $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }
}
