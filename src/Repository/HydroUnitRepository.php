<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HydroUnit;
use App\Entity\Place;
use App\Enum\UnitStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<HydroUnit>
 */
class HydroUnitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HydroUnit::class);
    }

    /**
     * @return list<HydroUnit>
     */
    public function findAllForPlace(Place $place): array
    {
        return $this->findBy(['place' => $place]);
    }

    /**
     * @return array<string, HydroUnit>
     */
    public function findAllIndexedByNumber(Place $place): array
    {
        /** @var array<string, HydroUnit> */
        return $this
            ->createQueryBuilder('h', 'h.mastrNumber')
            ->where('h.place = :place')
            ->setParameter('place', $place)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<HydroUnit>
     */
    public function findOperating(?Place $place = null): array
    {
        return (
            null === $place
                ? $this->findBy(['status' => UnitStatus::Operating])
                : $this->findBy(['place' => $place, 'status' => UnitStatus::Operating])
        );
    }
}
