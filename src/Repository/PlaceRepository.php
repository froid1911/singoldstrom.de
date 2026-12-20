<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Place;
use App\Enum\PlaceKind;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Place>
 */
class PlaceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Place::class);
    }

    public function findDefault(): ?Place
    {
        return $this->findOneBy(['isDefault' => true]);
    }

    public function findByPlz(string $plz): ?Place
    {
        return $this->findOneBy(['plz' => $plz]);
    }

    public function findByKey(string $key): ?Place
    {
        $place = $this
            ->createQueryBuilder('p')
            ->where('p.regionKey = :key OR (p.plz = :key AND p.kind != :plzKind)')
            ->setParameter('key', $key)
            ->setParameter('plzKind', PlaceKind::Plz)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $place instanceof Place ? $place : null;
    }

    /**
     * Known postal-code places (without region places), default place first, then alphabetically.
     *
     * @return list<Place>
     */
    public function findAllOrdered(): array
    {
        /** @var list<Place> */
        return $this
            ->createQueryBuilder('p')
            ->where('p.kind = :kind')
            ->setParameter('kind', PlaceKind::Plz)
            ->orderBy('p.isDefault', 'DESC')
            ->addOrderBy('p.name', 'ASC')
            ->addOrderBy('p.plz', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
