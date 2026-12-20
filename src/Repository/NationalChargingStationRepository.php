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

        /** @var list<NationalChargingStation> $stations */
        $stations = $qb->getQuery()->getResult();

        return $stations;
    }
}
