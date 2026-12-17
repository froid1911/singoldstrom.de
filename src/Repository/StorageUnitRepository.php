<?php

declare(strict_types=1);

namespace App\Repository;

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
     * @return array<string, StorageUnit>
     */
    public function findAllIndexedByNumber(): array
    {
        /** @var array<string, StorageUnit> */
        return $this->createQueryBuilder('s', 's.mastrNumber')->getQuery()->getResult();
    }

    /**
     * @return list<StorageUnit>
     */
    public function findOperating(): array
    {
        return $this->findBy(['status' => UnitStatus::Operating]);
    }
}
