<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportStatus;
use DateTimeImmutable;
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

    /**
     * @param Place|null $place Restrict to runs of one place; null returns the latest run of any place
     */
    public function findLatest(string $type, ?Place $place = null): ?ImportRun
    {
        return $this->findOneBy(['type' => $type, ...(null === $place ? [] : ['place' => $place])], [
            'startedAt' => 'DESC',
            'id' => 'DESC',
        ]);
    }

    /**
     * Place IDs whose latest irradiance or weather run deferred auxiliary work.
     *
     * @return array<int, true>
     */
    public function deferredPlaceIds(): array
    {
        $rows = $this
            ->getEntityManager()
            ->getConnection()
            ->fetchFirstColumn(
                'SELECT DISTINCT ir.place_id FROM import_run ir '
                . 'INNER JOIN ('
                . 'SELECT place_id, type, MAX(id) AS latest_id FROM import_run '
                . "WHERE place_id IS NOT NULL AND type IN ('irradiance', 'weather') GROUP BY place_id, type"
                . ') latest ON latest.latest_id = ir.id '
                . "WHERE ir.message LIKE '%deferred%'",
            );

        return array_fill_keys(array_map(intval(...), $rows), true);
    }

    public function findLatestSuccessful(string $type, ?Place $place = null): ?ImportRun
    {
        return $this->findOneBy([
            'type' => $type,
            'status' => ImportStatus::Success,
            ...(null === $place ? [] : ['place' => $place]),
        ], ['startedAt' => 'DESC', 'id' => 'DESC']);
    }

    /**
     * Latest run of the type for the place, with the latest place-independent run (nationwide import) as the
     * fallback. With $nationwideFirst the nationwide run wins and the place's own run is the fallback: for sources
     * whose data is read from the nationwide table first (charging stations).
     */
    public function findLatestForPlace(string $type, Place $place, bool $nationwideFirst = false): ?ImportRun
    {
        return $nationwideFirst
            ? $this->findLatestNationwide($type) ?? $this->findLatest($type, $place)
            : $this->findLatest($type, $place) ?? $this->findLatestNationwide($type);
    }

    public function findLatestSuccessfulForPlace(string $type, Place $place, bool $nationwideFirst = false): ?ImportRun
    {
        return $nationwideFirst
            ? $this->findLatestSuccessfulNationwide($type) ?? $this->findLatestSuccessful($type, $place)
            : $this->findLatestSuccessful($type, $place) ?? $this->findLatestSuccessfulNationwide($type);
    }

    private function findLatestSuccessfulNationwide(string $type): ?ImportRun
    {
        return $this->findOneBy(['type' => $type, 'status' => ImportStatus::Success, 'place' => null], [
            'startedAt' => 'DESC',
            'id' => 'DESC',
        ]);
    }

    private function findLatestNationwide(string $type): ?ImportRun
    {
        return $this->findOneBy(['type' => $type, 'place' => null], [
            'startedAt' => 'DESC',
            'id' => 'DESC',
        ]);
    }

    /**
     * Latest run state of the place read without ORM hydration, so a run finished by another request becomes visible
     * immediately (the identity map would keep returning the stale "running" entity while polling).
     *
     * @return array{status: string, rowCount: int, startedAt: DateTimeImmutable, finishedAt: ?DateTimeImmutable}|null
     */
    public function latestState(string $type, Place $place): ?array
    {
        $row = $this
            ->getEntityManager()
            ->getConnection()
            ->fetchAssociative(
                'SELECT status, row_count, started_at, finished_at FROM import_run WHERE type = ? AND place_id = ? ORDER BY started_at DESC, id DESC LIMIT 1',
                [$type, $place->id],
            );
        if (false === $row) {
            return null;
        }
        $status = $row['status'] ?? null;
        $started = $row['started_at'] ?? null;
        if (!is_string($status) || !is_string($started)) {
            return null;
        }
        $finished = $row['finished_at'] ?? null;

        return [
            'status' => $status,
            'rowCount' => is_numeric($row['row_count'] ?? null) ? (int) $row['row_count'] : 0,
            'startedAt' => new DateTimeImmutable($started),
            'finishedAt' => is_string($finished) && '' !== $finished ? new DateTimeImmutable($finished) : null,
        ];
    }

    public function save(ImportRun $run): void
    {
        $this->getEntityManager()->persist($run);
        $this->getEntityManager()->flush();
    }
}
