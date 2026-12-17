<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ImportRun;
use App\Enum\ImportStatus;
use App\Enum\ImportType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ImportRun>
 */
class ImportRunRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ImportRun::class);
    }

    public function findLatest(ImportType $type): ?ImportRun
    {
        return $this->findOneBy(['type' => $type], ['startedAt' => 'DESC', 'id' => 'DESC']);
    }

    public function findLatestSuccessful(ImportType $type): ?ImportRun
    {
        return $this->findOneBy(['type' => $type, 'status' => ImportStatus::Success], [
            'startedAt' => 'DESC',
            'id' => 'DESC',
        ]);
    }

    public function save(ImportRun $run): void
    {
        $this->getEntityManager()->persist($run);
        $this->getEntityManager()->flush();
    }
}
