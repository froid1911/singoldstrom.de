<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\HydroGauge;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<HydroGauge>
 */
class HydroGaugeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HydroGauge::class);
    }

    public function findByKey(string $key): ?HydroGauge
    {
        return $this->findOneBy(['gaugeKey' => $key]);
    }

    /**
     * @return list<HydroGauge>
     */
    public function findAllOrdered(): array
    {
        return $this->findBy([], ['id' => 'ASC']);
    }

    public function save(HydroGauge $gauge): void
    {
        $this->getEntityManager()->persist($gauge);
        $this->getEntityManager()->flush();
    }
}
