<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ChargingStation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ChargingStation>
 */
class ChargingStationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChargingStation::class);
    }

    /**
     * @return array<string, ChargingStation>
     */
    public function findAllIndexedById(): array
    {
        /** @var array<string, ChargingStation> */
        return $this->createQueryBuilder('c', 'c.externalId')->getQuery()->getResult();
    }

    /**
     * @return list<ChargingStation>
     */
    public function findAllOrdered(): array
    {
        return $this->findBy([], ['totalPowerKw' => 'DESC', 'externalId' => 'ASC']);
    }
}
