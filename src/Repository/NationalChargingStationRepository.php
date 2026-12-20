<?php

declare(strict_types=1);

namespace App\Repository;

use App\Charging\GeoDistance;
use App\Entity\NationalChargingStation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<NationalChargingStation>
 */
class NationalChargingStationRepository extends ServiceEntityRepository
{
    private const float KM_PER_DEGREE = 111.32;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NationalChargingStation::class);
    }

    /**
     * Stations within the radius around the given centre, largest charging power first.
     *
     * @return list<NationalChargingStation>
     */
    public function findWithin(float $latitude, float $longitude, float $radiusKm): array
    {
        $latDelta = $radiusKm / self::KM_PER_DEGREE;
        $lonDelta = $radiusKm / (self::KM_PER_DEGREE * max(0.2, cos(deg2rad($latitude))));
        /** @var list<NationalChargingStation> $candidates */
        $candidates = $this
            ->createQueryBuilder('s')
            ->where('s.latitude BETWEEN :latFrom AND :latTo')
            ->andWhere('s.longitude BETWEEN :lonFrom AND :lonTo')
            ->setParameter('latFrom', $latitude - $latDelta)
            ->setParameter('latTo', $latitude + $latDelta)
            ->setParameter('lonFrom', $longitude - $lonDelta)
            ->setParameter('lonTo', $longitude + $lonDelta)
            ->getQuery()
            ->getResult();

        $within = array_filter(
            $candidates,
            static fn(NationalChargingStation $s): bool => (
                GeoDistance::km($latitude, $longitude, $s->latitude, $s->longitude) <= $radiusKm
            ),
        );
        $list = array_values($within);
        usort(
            $list,
            static fn(NationalChargingStation $a, NationalChargingStation $b): int => (
                [$b->totalPowerKw, $a->externalId] <=> [$a->totalPowerKw, $b->externalId]
            ),
        );

        return $list;
    }

    /**
     * @param list<string>|null $postalCodes
     * @param array{minLat: float, maxLat: float, minLon: float, maxLon: float} $bounds
     */
    public function countInBounds(?array $postalCodes, array $bounds): int
    {
        $qb = $this->createQueryBuilder('s')->select('COUNT(s.id)');
        $this->applyRegion($qb, $postalCodes);
        $qb
            ->andWhere('s.latitude BETWEEN :minLat AND :maxLat')
            ->andWhere('s.longitude BETWEEN :minLon AND :maxLon')
            ->setParameter('minLat', $bounds['minLat'])
            ->setParameter('maxLat', $bounds['maxLat'])
            ->setParameter('minLon', $bounds['minLon'])
            ->setParameter('maxLon', $bounds['maxLon']);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @param list<string>|null $postalCodes
     * @param array{minLat: float, maxLat: float, minLon: float, maxLon: float} $bounds
     *
     * @return list<NationalChargingStation>
     */
    public function findInBounds(?array $postalCodes, array $bounds, int $limit): array
    {
        $qb = $this->createQueryBuilder('s')->orderBy('s.totalPowerKw', 'DESC')->addOrderBy('s.externalId', 'ASC');
        $this->applyRegion($qb, $postalCodes);
        $qb
            ->andWhere('s.latitude BETWEEN :minLat AND :maxLat')
            ->andWhere('s.longitude BETWEEN :minLon AND :maxLon')
            ->setParameter('minLat', $bounds['minLat'])
            ->setParameter('maxLat', $bounds['maxLat'])
            ->setParameter('minLon', $bounds['minLon'])
            ->setParameter('maxLon', $bounds['maxLon'])
            ->setMaxResults($limit);
        return self::onlyStations($qb->getQuery()->getResult());
    }

    /**
     * @return list<NationalChargingStation>
     */
    private static function onlyStations(mixed $result): array
    {
        if (!is_array($result)) {
            return [];
        }

        return array_values(array_filter(
            $result,
            static fn(mixed $station): bool => $station instanceof NationalChargingStation,
        ));
    }

    /**
     * Aggregates the stations in the given region/viewport into a geographic grid.
     *
     * @param list<string>|null $postalCodes
     * @param array{minLat: float, maxLat: float, minLon: float, maxLon: float}|null $bounds
     *
     * @return list<array<string, mixed>>
     */
    public function clusterInBounds(?array $postalCodes, ?array $bounds, float $cellSize): array
    {
        $params = [];
        $where = self::whereSql($postalCodes, $bounds, $params);
        $cell = sprintf('%.6F', max(0.001, $cellSize));
        $sql =
            'SELECT AVG(latitude) AS latitude, AVG(longitude) AS longitude, COUNT(*) AS station_count, '
            . 'COALESCE(SUM(charge_point_count), 0) AS charge_points, COALESCE(SUM(total_power_kw), 0) AS power_kw, '
            . "COALESCE(SUM(CASE WHEN type = 'fast' THEN charge_point_count ELSE 0 END), 0) AS fast_points "
            . 'FROM national_charging_station '
            . $where
            . " GROUP BY FLOOR(latitude / {$cell}), FLOOR(longitude / {$cell}) "
            . 'ORDER BY station_count DESC LIMIT 8000';

        /** @var list<array<string, mixed>> $rows */
        return $this->getEntityManager()->getConnection()->fetchAllAssociative($sql, $params);
    }

    /**
     * @param list<string>|null $postalCodes
     * @param array{minLat: float, maxLat: float, minLon: float, maxLon: float}|null $bounds
     * @param list<mixed> $params
     */
    private static function whereSql(?array $postalCodes, ?array $bounds, array &$params): string
    {
        $conditions = [];
        if (null !== $postalCodes) {
            if ([] === $postalCodes) {
                return 'WHERE 1 = 0';
            }
            $conditions[] = 'postal_code IN (' . implode(', ', array_fill(0, count($postalCodes), '?')) . ')';
            array_push($params, ...$postalCodes);
        }
        if (null !== $bounds) {
            $conditions[] = 'latitude BETWEEN ? AND ?';
            $conditions[] = 'longitude BETWEEN ? AND ?';
            array_push($params, $bounds['minLat'], $bounds['maxLat'], $bounds['minLon'], $bounds['maxLon']);
        }

        return [] === $conditions ? '' : 'WHERE ' . implode(' AND ', $conditions);
    }

    /**
     * @param list<string>|null $postalCodes
     */
    private function applyRegion(\Doctrine\ORM\QueryBuilder $qb, ?array $postalCodes): void
    {
        if (null === $postalCodes) {
            return;
        }
        if ([] === $postalCodes) {
            $qb->andWhere('1 = 0');

            return;
        }
        $qb->andWhere('s.postalCode IN (:codes)')->setParameter('codes', $postalCodes);
    }

    /**
     * Stations of a region (postal codes), largest charging power first; null returns all stations of Germany.
     *
     * @param list<string>|null $postalCodes
     *
     * @return list<NationalChargingStation>
     */
    public function findByPostalCodes(?array $postalCodes): array
    {
        $qb = $this->createQueryBuilder('s')->orderBy('s.totalPowerKw', 'DESC')->addOrderBy('s.externalId', 'ASC');
        if (null !== $postalCodes) {
            if ([] === $postalCodes) {
                return [];
            }
            $qb->where('s.postalCode IN (:codes)')->setParameter('codes', $postalCodes);
        }

        return self::onlyStations($qb->getQuery()->getResult());
    }
}
