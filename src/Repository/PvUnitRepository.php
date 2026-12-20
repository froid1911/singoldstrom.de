<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Place;
use App\Entity\PvUnit;
use App\Enum\UnitStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PvUnit>
 */
class PvUnitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PvUnit::class);
    }

    /**
     * @return list<PvUnit>
     */
    public function findAllForPlace(Place $place): array
    {
        return $this->findBy(['place' => $place]);
    }

    /**
     * @return array<string, PvUnit>
     */
    public function findAllIndexedByNumber(Place $place): array
    {
        /** @var array<string, PvUnit> */
        return $this
            ->createQueryBuilder('u', 'u.mastrNumber')
            ->where('u.place = :place')
            ->setParameter('place', $place)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<PvUnit>
     */
    public function findOperating(Place $place): array
    {
        return $this->findBy(['place' => $place, 'status' => UnitStatus::Operating]);
    }

    /**
     * Operating units of municipal operators, largest first.
     *
     * @return list<PvUnit>
     */
    public function findMunicipalOperating(Place $place): array
    {
        return $this->findBy(['place' => $place, 'status' => UnitStatus::Operating, 'municipal' => true], [
            'grossKwp' => 'DESC',
        ]);
    }

    public function sumOperatingKwp(Place $place): float
    {
        $value = $this
            ->createQueryBuilder('u')
            ->select('COALESCE(SUM(u.grossKwp), 0)')
            ->where('u.place = :place')
            ->andWhere('u.status = :status')
            ->setParameter('place', $place)
            ->setParameter('status', UnitStatus::Operating)
            ->getQuery()
            ->getSingleScalarResult();

        return is_numeric($value) ? (float) $value : 0.0;
    }
}
