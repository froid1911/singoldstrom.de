<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Place;
use App\Entity\StorageUnit;
use App\Enum\UnitStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<StorageUnit>
 */
class StorageUnitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StorageUnit::class);
    }

    /**
     * @return list<StorageUnit>
     */
    public function findAllForPlace(Place $place): array
    {
        return $this->findBy(['place' => $place]);
    }

    /**
     * @return array<string, StorageUnit>
     */
    public function findAllIndexedByNumber(Place $place): array
    {
        /** @var array<string, StorageUnit> */
        return $this
            ->createQueryBuilder('s', 's.mastrNumber')
            ->where('s.place = :place')
            ->setParameter('place', $place)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<StorageUnit>
     */
    public function findOperating(Place $place): array
    {
        return $this->findBy(['place' => $place, 'status' => UnitStatus::Operating]);
    }
}
