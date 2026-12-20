<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\OrientationBucket;
use App\Entity\Place;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OrientationBucket>
 */
class OrientationBucketRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrientationBucket::class);
    }

    /**
     * @return list<OrientationBucket>
     */
    public function findAllForPlace(Place $place): array
    {
        return $this->findBy(['place' => $place]);
    }
}
