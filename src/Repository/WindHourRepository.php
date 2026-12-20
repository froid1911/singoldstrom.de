<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Place;
use App\Entity\WindHour;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Hourly wind speeds, read and written through DBAL (one row per hour and place, UTC).
 *
 * @extends ServiceEntityRepository<WindHour>
 */
class WindHourRepository extends ServiceEntityRepository
{
    public const string FORECAST = 'forecast';
    private const string FORMAT = 'Y-m-d H:i:s';

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WindHour::class);
    }

    /**
     * @param array<int, float> $speeds unix timestamp (start of hour, UTC) => m/s
     *
     * @return int rows written
     */
    public function upsert(Place $place, array $speeds, DateTimeImmutable $now, string $source = self::FORECAST): int
    {
        if ([] === $speeds || null === $place->id) {
            return 0;
        }
        $connection = $this->getEntityManager()->getConnection();
        $existing = array_fill_keys(
            array_map(
                static fn(mixed $value): string => (string) $value,
                $connection->fetchFirstColumn('SELECT hour FROM wind_hour WHERE place_id = ? AND hour BETWEEN ? AND ?', [
                    $place->id,
                    gmdate(self::FORMAT, min(array_keys($speeds))),
                    gmdate(self::FORMAT, max(array_keys($speeds))),
                ]),
            ),
            true,
        );
        $updated = $now->setTimezone(new DateTimeZone('UTC'))->format(self::FORMAT);

        return $connection->transactional(static function (Connection $connection) use (
            $place,
            $speeds,
            $source,
            $existing,
            $updated,
        ): int {
            foreach ($speeds as $timestamp => $speed) {
                $hour = gmdate(self::FORMAT, $timestamp);
                $row = ['speed_ms' => $speed, 'source' => $source, 'updated_at' => $updated];
                if (array_key_exists($hour, $existing)) {
                    $connection->update('wind_hour', $row, ['place_id' => $place->id, 'hour' => $hour]);
                    continue;
                }
                $connection->insert('wind_hour', ['place_id' => $place->id, 'hour' => $hour, ...$row]);
            }

            return count($speeds);
        });
    }

    /**
     * @return array<int, float> unix timestamp (UTC) => m/s for [from, to), ascending
     */
    public function speeds(Place $place, DateTimeImmutable $fromUtc, DateTimeImmutable $toUtc): array
    {
        $utc = new DateTimeZone('UTC');
        $rows = $this
            ->getEntityManager()
            ->getConnection()
            ->fetchAllKeyValue('SELECT hour, speed_ms FROM wind_hour WHERE place_id = ? AND hour >= ? AND hour < ? ORDER BY hour', [
                $place->id,
                $fromUtc->setTimezone($utc)->format(self::FORMAT),
                $toUtc->setTimezone($utc)->format(self::FORMAT),
            ]);
        $result = [];
        foreach ($rows as $hour => $speed) {
            if (!is_numeric($speed)) {
                continue;
            }
            $result[new DateTimeImmutable((string) $hour, $utc)->getTimestamp()] = (float) $speed;
        }

        return $result;
    }

    /**
     * @return array{at: DateTimeImmutable, speedMs: float}|null
     */
    public function latest(Place $place, ?DateTimeImmutable $until = null): ?array
    {
        $utc = new DateTimeZone('UTC');
        $row = $this
            ->getEntityManager()
            ->getConnection()
            ->fetchAssociative('SELECT hour, speed_ms FROM wind_hour WHERE place_id = ? AND hour <= ? ORDER BY hour DESC LIMIT 1', [
                $place->id,
                ($until ?? new DateTimeImmutable('now', $utc))->setTimezone($utc)->format(self::FORMAT),
            ]);
        if (false === $row || !is_numeric($row['speed_ms'])) {
            return null;
        }

        return [
            'at' => new DateTimeImmutable((string) $row['hour'], new DateTimeZone('UTC')),
            'speedMs' => (float) $row['speed_ms'],
        ];
    }

    public function purgeBefore(DateTimeImmutable $before): int
    {
        return (int) $this
            ->getEntityManager()
            ->getConnection()
            ->executeStatement('DELETE FROM wind_hour WHERE hour < ?', [
                $before->setTimezone(new DateTimeZone('UTC'))->format(self::FORMAT),
            ]);
    }
}
