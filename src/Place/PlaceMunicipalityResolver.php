<?php

declare(strict_types=1);

namespace App\Place;

use App\Entity\Place;
use App\Enum\PlaceKind;
use App\EvShare\KbaEvShareClient;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Resolves the 8-digit municipality key (AGS) of a place via the KBA municipality polygons and stores it on the
 * place. Used by the electric car share and by the consumption sources/estimate.
 */
final readonly class PlaceMunicipalityResolver
{
    private const string MISS_PREFIX = 'singoldstrom.kba.miss.';
    /** A failed lookup (KBA down) is retried after an hour, a point outside every municipality after a day */
    private const int FAILURE_TTL_SECONDS = 3600;
    private const int NOT_FOUND_TTL_SECONDS = 86_400;

    public function __construct(
        private KbaEvShareClient $client,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
        #[Autowire(service: 'cache.place_budget')]
        private CacheItemPoolInterface $cache,
    ) {}

    public function resolve(Place $place): ?string
    {
        $existing = $place->municipalityKey;
        if (null !== $existing && 1 === preg_match('/^\d{8}$/', $existing)) {
            return $existing;
        }
        if (!in_array($place->kind, [PlaceKind::Plz, PlaceKind::City, PlaceKind::District], true)) {
            return null;
        }
        // Every request of a place asks for its municipality: remember misses instead of asking KBA again each time
        $miss = $this->cache->getItem(self::MISS_PREFIX . $place->kind->value . '.' . $place->plz);
        if ($miss->isHit()) {
            return null;
        }
        try {
            $resolved = $this->client->resolve($place->latitude, $place->longitude);
        } catch (RuntimeException|InvalidArgumentException $exception) {
            $this->logger->warning('KBA resolution for {place} failed: {message}', [
                'place' => $place->plz,
                'message' => $exception->getMessage(),
            ]);
            $this->cache->save($miss->set(true)->expiresAfter(self::FAILURE_TTL_SECONDS));

            return null;
        }
        if (null === $resolved) {
            $this->cache->save($miss->set(true)->expiresAfter(self::NOT_FOUND_TTL_SECONDS));

            return null;
        }
        $place->rememberMunicipalityKey($resolved['ags']);
        $this->entityManager->persist($place);
        $this->entityManager->flush();

        return $resolved['ags'];
    }
}
