<?php

declare(strict_types=1);

namespace App\EvShare;

use App\Entity\EvShare;
use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportType;
use App\Enum\PlaceKind;
use App\Import\ImportFinishedEvent;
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
        $run = new ImportRun(ImportType::EvShare, $now);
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
        $ags = $place->municipalityKey;
        if (null === $ags || '' === $ags) {
            if (!in_array($place->kind, [PlaceKind::Plz, PlaceKind::City, PlaceKind::District], true)) {
                return;
            }
            try {
                $resolved = $this->client->resolve($place->latitude, $place->longitude);
            } catch (RuntimeException|InvalidArgumentException $exception) {
                $this->logger->warning('KBA resolution for {place} failed: {message}', [
                    'place' => $place->plz,
                    'message' => $exception->getMessage(),
                ]);

                return;
            }
            if (null === $resolved) {
                return;
            }
            $ags = $resolved['ags'];
            $place->rememberMunicipalityKey($ags);
            $this->entityManager->persist($place);
            $this->entityManager->flush();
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
        $existing = $this->rows->findIndexed();
        foreach ($fetched as $row) {
            $key = $row['ags'] . '|' . $row['period'];
            $entity = $existing[$key] ?? null;
            if (null === $entity) {
                $entity = new EvShare($row['ags'], new DateTimeImmutable($row['period'] . '-01'), $now);
                $this->entityManager->persist($entity);
                $existing[$key] = $entity;
            }
            $entity->update($row['municipality'], $row['share'], $now);
        }
        $this->entityManager->flush();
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
            } elseif ($name !== $municipality['name']) {
                $warnings[] = sprintf('%s is "%s", expected "%s"', $municipality['ags'], $name, $municipality['name']);
            }
        }

        return $warnings;
    }
}
