<?php

declare(strict_types=1);

namespace App\Place;

use App\Entity\Place;
use App\Repository\PlaceRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Finds known places and creates new ones from a postal code (geocoded once, then cached in the place table).
 */
final readonly class PlaceResolver
{
    /**
     * @param list<string> $defaultPostalCodes
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PlaceRepository $places,
        private PlzDirectory $directory,
        private RegionDirectory $regions,
        private PlzGeocoder $geocoder,
        private ClockInterface $clock,
        #[Autowire('%app.city.name%')]
        private string $defaultName,
        #[Autowire('%app.city.municipality_key%')]
        private string $defaultMunicipalityKey,
        #[Autowire('%app.city.postal_codes%')]
        private array $defaultPostalCodes,
        #[Autowire('%app.city.latitude%')]
        private float $defaultLatitude,
        #[Autowire('%app.city.longitude%')]
        private float $defaultLongitude,
        #[Autowire('%app.city.state%')]
        private string $defaultState = 'Bayern',
    ) {}

    public function defaultPlace(): Place
    {
        $place = $this->places->findDefault();
        if (null !== $place) {
            if (null === $place->state || '' === $place->state || null === $place->stateCode) {
                $place->rememberState($this->defaultState);
                $this->entityManager->flush();
            }

            return $place;
        }

        $place = new Place(
            $this->defaultPostalCodes[0] ?? '86830',
            $this->defaultName,
            $this->defaultLatitude,
            $this->defaultLongitude,
            $this->clock->now(),
            state: $this->defaultState,
            stateCode: PlaceState::code($this->defaultState),
            municipalityKey: $this->defaultMunicipalityKey,
            postalCodes: $this->defaultPostalCodes,
            isDefault: true,
        );
        $this->entityManager->persist($place);
        $this->entityManager->flush();

        return $place;
    }

    public function findByPlz(string $plz): ?Place
    {
        return $this->places->findByPlz($plz);
    }

    /**
     * Known place or a new region place created from the bundled region directory (`?area=...`).
     */
    public function findOrCreateArea(string $key): ?Place
    {
        $existing = $this->findArea($key);
        if (null !== $existing) {
            return $existing;
        }
        $region = $this->regions->find($key);
        if (null === $region) {
            return null;
        }

        return $this->createArea($region);
    }

    private function findArea(string $key): ?Place
    {
        $existing = $this->places->findByKey($key);
        if (null === $existing) {
            return null;
        }
        if (null === $existing->regionKey || null === $existing->stateCode) {
            $existing->rememberRegionKey($key);
            $existing->rememberState($existing->state ?? '');
            $this->entityManager->flush();
        }

        return $existing;
    }

    private function createArea(RegionEntry $region): Place
    {
        $place = new Place(
            $region->key,
            $region->name,
            $region->latitude,
            $region->longitude,
            $this->clock->now(),
            $region->district,
            $region->state,
            postalCodes: $region->postalCodes,
            kind: $region->kind,
            regionKey: $region->key,
        );
        try {
            $this->entityManager->persist($place);
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            $this->entityManager->clear();
            $existing = $this->places->findByKey($region->key);
            if (null === $existing) {
                throw new GeocodingFailed(sprintf('Gebiet %s konnte nicht gespeichert werden.', $region->key));
            }

            return $existing;
        }

        return $place;
    }

    /**
     * Known place or geocoded new place. Null when the postal code cannot be resolved.
     *
     * @throws GeocodingFailed when the geocoder is unreachable
     */
    public function findOrCreate(string $plz): ?Place
    {
        $existing = $this->places->findByPlz($plz);
        if (null !== $existing) {
            return $existing;
        }
        if ($plz === ($this->defaultPostalCodes[0] ?? null)) {
            return $this->defaultPlace();
        }
        $geocoded = $this->directory->find($plz)?->toGeocodedPlace() ?? $this->geocoder->geocode($plz);

        return null === $geocoded ? null : $this->createPlace($plz, $geocoded);
    }

    private function createPlace(string $plz, GeocodedPlace $geocoded): Place
    {
        $place = new Place(
            $plz,
            $geocoded->name,
            $geocoded->latitude,
            $geocoded->longitude,
            $this->clock->now(),
            $geocoded->district,
            $geocoded->state,
        );
        try {
            $this->entityManager->persist($place);
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            // Two requests for the same new PLZ raced; the row from the other request wins.
            $this->entityManager->clear();
            $existing = $this->places->findByPlz($plz);
            if (null === $existing) {
                throw new GeocodingFailed(sprintf('Ort für PLZ %s konnte nicht gespeichert werden.', $plz));
            }

            return $existing;
        }

        return $place;
    }

    /**
     * @return list<Place>
     */
    public function all(): array
    {
        $place = $this->places->findAllOrdered();
        if ([] === $place) {
            return [$this->defaultPlace()];
        }

        return $place;
    }
}
