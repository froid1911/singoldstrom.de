<?php

declare(strict_types=1);

namespace App\Place;

use App\Entity\Place;
use App\Repository\PlaceRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Finds known places and creates new ones from the bundled postal-code directory (the result is cached in the
 * place table). Unknown postal codes are never sent to a live geocoder from public requests.
 */
final readonly class PlaceResolver
{
    /**
     * @param list<string> $defaultPostalCodes
     */
    public function __construct(
        private ManagerRegistry $registry,
        private PlzDirectory $directory,
        private RegionDirectory $regions,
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
        $places = $this->places();
        $place = $places->findDefault();
        if (null !== $place) {
            if (null === $place->state || '' === $place->state || null === $place->stateCode) {
                $place->rememberState($this->defaultState);
                $this->manager()->flush();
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
        $manager = $this->manager();
        $manager->persist($place);
        $manager->flush();

        return $place;
    }

    public function findByPlz(string $plz): ?Place
    {
        return $this->places()->findByPlz($plz);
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
        $places = $this->places();
        $existing = $places->findByKey($key);
        if (null === $existing) {
            return null;
        }
        if (null === $existing->regionKey || null === $existing->stateCode) {
            $existing->rememberRegionKey($key);
            $existing->rememberState($existing->state ?? '');
            $this->manager()->flush();
        }

        return $existing;
    }

    private function createArea(RegionEntry $region): Place
    {
        $manager = $this->manager();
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
            $manager->persist($place);
            $manager->flush();
        } catch (UniqueConstraintViolationException) {
            // Two requests created the same area; reset the closed entity manager and read the winner.
            $existing = $this->places($this->manager())->findByKey($region->key);
            if (null === $existing) {
                throw new GeocodingFailed(sprintf('Gebiet %s konnte nicht gespeichert werden.', $region->key));
            }

            return $existing;
        }

        return $place;
    }

    /**
     * Known place or a new place from the bundled postal-code directory. Null when the postal code is unknown.
     */
    public function findOrCreate(string $plz): ?Place
    {
        $existing = $this->places()->findByPlz($plz);
        if (null !== $existing) {
            return $existing;
        }
        if ($plz === ($this->defaultPostalCodes[0] ?? null)) {
            return $this->defaultPlace();
        }
        $entry = $this->directory->find($plz);
        if (null === $entry) {
            return null;
        }

        return $this->createPlace($plz, $entry->toGeocodedPlace());
    }

    private function createPlace(string $plz, GeocodedPlace $geocoded): Place
    {
        $manager = $this->manager();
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
            $manager->persist($place);
            $manager->flush();
        } catch (UniqueConstraintViolationException) {
            // Two requests for the same new PLZ raced; reset the closed entity manager and read the winner.
            $existing = $this->places($this->manager())->findByPlz($plz);
            if (null === $existing) {
                throw new GeocodingFailed(sprintf('Ort für PLZ %s konnte nicht gespeichert werden.', $plz));
            }

            return $existing;
        }

        return $place;
    }

    private function manager(): EntityManagerInterface
    {
        $manager = $this->registry->getManagerForClass(Place::class);
        if ($manager instanceof EntityManagerInterface && !$manager->isOpen()) {
            $manager = $this->registry->resetManager();
        }
        if (!$manager instanceof EntityManagerInterface) {
            throw new LogicException('Doctrine entity manager for places is unavailable.');
        }

        return $manager;
    }

    private function places(?EntityManagerInterface $manager = null): PlaceRepository
    {
        $repository = ($manager ?? $this->manager())->getRepository(Place::class);
        if (!$repository instanceof PlaceRepository) {
            throw new LogicException('Place repository is unavailable.');
        }

        return $repository;
    }

    /**
     * @return list<Place>
     */
    public function all(): array
    {
        $place = $this->places()->findAllOrdered();
        if ([] === $place) {
            return [$this->defaultPlace()];
        }

        return $place;
    }
}
