<?php

declare(strict_types=1);

namespace App\Place;

use App\Entity\Place;
use App\Enum\PlaceKind;
use App\EvShare\KbaEvShareClient;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Resolves the 8-digit municipality key (AGS) of a place via the KBA municipality polygons and stores it on the
 * place. Used by the electric car share and by the consumption sources/estimate.
 */
final readonly class PlaceMunicipalityResolver
{
    public function __construct(
        private KbaEvShareClient $client,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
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
        try {
            $resolved = $this->client->resolve($place->latitude, $place->longitude);
        } catch (RuntimeException|InvalidArgumentException $exception) {
            $this->logger->warning('KBA resolution for {place} failed: {message}', [
                'place' => $place->plz,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
        if (null === $resolved) {
            return null;
        }
        $place->rememberMunicipalityKey($resolved['ags']);
        $this->entityManager->persist($place);
        $this->entityManager->flush();

        return $resolved['ags'];
    }
}
