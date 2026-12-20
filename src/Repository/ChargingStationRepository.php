<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ChargingStation;
use App\Entity\Place;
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
     * @return list<ChargingStation>
     */
    public function findAllForPlace(Place $place): array
    {
        return $this->findBy(['place' => $place]);
    }

    /**
     * @return array<string, ChargingStation>
     */
    public function findAllIndexedById(Place $place): array
    {
        /** @var array<string, ChargingStation> */
        return $this
            ->createQueryBuilder('c', 'c.externalId')
            ->where('c.place = :place')
            ->setParameter('place', $place)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<ChargingStation>
     */
    public function findAllOrdered(Place $place): array
    {
        return $this->findBy(['place' => $place], ['totalPowerKw' => 'DESC', 'externalId' => 'ASC']);
    }
}
