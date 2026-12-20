<?php

declare(strict_types=1);

namespace App\EvShare;

use App\Entity\EvShare;
use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportType;
use App\Import\ImportFinishedEvent;
use App\Place\PlaceMunicipalityResolver;
use App\Repository\EvShareRepository;
use App\Repository\ImportRunRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Fetches the electric car share of configured municipalities and upserts it. A failed fetch keeps all rows;
 * an answer without rows for the city itself (first municipality) counts as failed, so stale data gets noticed.
 * Warns (in the run message) about municipalities without rows or with another name than configured.
 * Non-default places resolve their municipality by coordinates on first use and are refreshed lazily after
 * app.ev_share.max_age_days when their page is requested.
 */
final readonly class EvShareUpdater
{
    /**
     * @param list<array{ags: string, name: string}> $municipalities
     */
    public function __construct(
        private KbaEvShareClient $client,
        private EvShareRepository $rows,
        private ImportRunRepository $importRuns,
        private EntityManagerInterface $entityManager,
        private EventDispatcherInterface $dispatcher,
        private PlaceMunicipalityResolver $municipalityResolver,
        private ClockInterface $clock,
        private LoggerInterface $logger,
        #[Autowire('%app.ev_share.municipalities%')]
        private array $municipalities,
        #[Autowire('%app.ev_share.max_age_days%')]
        private int $maxAgeDays,
    ) {}

    public function update(): ImportRun
    {
        $now = $this->clock->now();
        $run = new ImportRun(ImportType::EV_SHARE, $now);
        $this->importRuns->save($run);

        try {
            $fetched = $this->client->fetch(array_column($this->municipalities, 'ags'));
            $primary = $this->municipalities[0]['ags'] ?? '';
            if (!in_array($primary, array_column($fetched, 'ags'), true)) {
                throw new RuntimeException(sprintf('no rows for %s', $primary));
            }
            $this->store($fetched, $now);
            $warnings = $this->warnings($fetched);
            $run->succeed(count($fetched), $this->clock->now(), [] === $warnings ? null : implode('; ', $warnings));
        } catch (RuntimeException|InvalidArgumentException $exception) {
            $run->fail($exception->getMessage(), $this->clock->now());
        }

        $this->importRuns->save($run);
        $this->dispatcher->dispatch(new ImportFinishedEvent($run));

        return $run;
    }

    /**
     * Resolves the municipality (AGS) of a non-default place by coordinates if needed and refreshes its KBA rows
     * when they are missing or older than max_age_days. External failures never break the page; existing rows stay.
     */
    public function ensureForPlace(Place $place): void
    {
        if ($place->isDefault) {
            return;
        }
        $ags = $this->municipalityResolver->resolve($place);
        if (null === $ags) {
            return;
        }
        $latest = $this->rows->latestFetchedAtFor($ags);
        if (
            null !== $latest
            && $latest->getTimestamp() > ($this->clock->now()->getTimestamp() - ($this->maxAgeDays * 86_400))
        ) {
            return;
        }
        try {
            $fetched = $this->client->fetch([$ags]);
        } catch (RuntimeException|InvalidArgumentException $exception) {
            $this->logger->warning('KBA refresh for {ags} failed: {message}', [
                'ags' => $ags,
                'message' => $exception->getMessage(),
            ]);

            return;
        }
        if ([] === $fetched) {
            return;
        }
        $this->store($fetched, $this->clock->now());
    }

    /**
     * @param list<array{ags: string, municipality: string, period: string, share: float}> $fetched
     */
    private function store(array $fetched, DateTimeImmutable $now): void
    {
        // One upsert per batch: a parallel request (or the monthly update) storing the same municipality must update
        // the row, not fail on the unique key and close the EntityManager
        $connection = $this->entityManager->getConnection();
        $fetchedAt = $now->format('Y-m-d H:i:s');
        foreach (array_chunk($fetched, 500) as $batch) {
            $params = [];
            foreach ($batch as $row) {
                array_push(
                    $params,
                    $row['ags'],
                    $row['period'] . '-01',
                    $row['municipality'],
                    $row['share'],
                    $fetchedAt,
                );
            }
            $connection->executeStatement(
                'INSERT INTO ev_share (ags, period, municipality, share_percent, fetched_at) VALUES '
                . implode(', ', array_fill(0, count($batch), '(?, ?, ?, ?, ?)'))
                . ' ON DUPLICATE KEY UPDATE municipality = VALUES(municipality), '
                . 'share_percent = VALUES(share_percent), fetched_at = VALUES(fetched_at)',
                $params,
            );
        }
        // Rows this request already loaded would otherwise keep their old values
        foreach ($this->entityManager->getUnitOfWork()->getIdentityMap()[EvShare::class] ?? [] as $entity) {
            $this->entityManager->refresh($entity);
        }
    }

    /**
     * @param list<array{ags: string, municipality: string, period: string, share: float}> $fetched
     *
     * @return list<string>
     */
    private function warnings(array $fetched): array
    {
        $names = array_column($fetched, 'municipality', 'ags');
        $warnings = [];
        foreach ($this->municipalities as $municipality) {
            $name = $names[$municipality['ags']] ?? null;
            if (null === $name) {
                $warnings[] = sprintf('no rows for %s', $municipality['ags']);
                continue;
            }
            if ($name !== $municipality['name']) {
                $warnings[] = sprintf('%s is "%s", expected "%s"', $municipality['ags'], $name, $municipality['name']);
            }
        }

        return $warnings;
    }
}
