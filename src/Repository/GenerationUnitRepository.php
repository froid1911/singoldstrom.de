<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\GenerationUnit;
use App\Entity\Place;
use App\Enum\UnitStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GenerationUnit>
 */
class GenerationUnitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GenerationUnit::class);
    }

    /**
     * @return list<GenerationUnit>
     */
    public function findAllForPlace(Place $place): array
    {
        return $this->findBy(['place' => $place]);
    }

    /**
     * @return array<string, GenerationUnit>
     */
    public function findAllIndexedByNumber(Place $place): array
    {
        /** @var array<string, GenerationUnit> */
        return $this
            ->createQueryBuilder('g', 'g.mastrNumber')
            ->where('g.place = :place')
            ->setParameter('place', $place)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<GenerationUnit>
     */
    public function findOperating(Place $place): array
    {
        return $this->findBy(['place' => $place, 'status' => UnitStatus::Operating]);
    }

    /**
     * @return list<GenerationUnit>
     */
    public function findMunicipalOperating(Place $place): array
    {
        return $this->findBy([
            'place' => $place,
            'municipal' => true,
            'status' => UnitStatus::Operating,
        ]);
    }
}
