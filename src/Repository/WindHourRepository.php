<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Place;
use App\Entity\WindHour;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
        $updated = $now->setTimezone(new DateTimeZone('UTC'))->format(self::FORMAT);
        // One statement per batch, so concurrent writers (cron and a visitor) update the same hour instead of
        // colliding on the unique key
        $connection = $this->getEntityManager()->getConnection();
        foreach (array_chunk($speeds, 1000, true) as $batch) {
            $params = [];
            foreach ($batch as $timestamp => $speed) {
                array_push($params, $place->id, gmdate(self::FORMAT, $timestamp), $speed, $source, $updated);
            }
            $connection->executeStatement(
                'INSERT INTO wind_hour (place_id, hour, speed_ms, source, updated_at) VALUES '
                . implode(', ', array_fill(0, count($batch), '(?, ?, ?, ?, ?)'))
                . ' ON DUPLICATE KEY UPDATE speed_ms = VALUES(speed_ms), source = VALUES(source), '
                . 'updated_at = VALUES(updated_at)',
                $params,
            );
        }

        return count($speeds);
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
