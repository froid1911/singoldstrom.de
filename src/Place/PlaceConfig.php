<?php

declare(strict_types=1);

namespace App\Place;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Reads the place definitions for the extraction commands: the default place from app.city.* or one entry of the
 * places file written by the GitHub Actions workflows (GET /api/internal/places).
 */
final readonly class PlaceConfig
{
    /**
     * @param list<string> $defaultPostalCodes
     */
    public function __construct(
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
    ) {}

    public function default(): PlaceDefinition
    {
        return new PlaceDefinition(
            $this->defaultPostalCodes[0] ?? '86830',
            $this->defaultName,
            '' === $this->defaultMunicipalityKey ? null : $this->defaultMunicipalityKey,
            $this->defaultPostalCodes,
            $this->defaultLatitude,
            $this->defaultLongitude,
        );
    }

    /**
     * @param string $file JSON file with {"places": [...]} (or a bare list of places)
     * @param string $plz selected place; empty selects the first entry (the default place)
     */
    public function fromFile(string $file, string $plz = ''): PlaceDefinition
    {
        $content = is_file($file) ? file_get_contents($file) : false;
        if (false === $content) {
            throw new RuntimeException(sprintf('Places file not found: %s', $file));
        }
        $data = json_decode($content, true);
        if (!is_array($data)) {
            throw new RuntimeException(sprintf('Invalid JSON in places file: %s', $file));
        }
        $rows = is_array($data['places'] ?? null) ? $data['places'] : $data;
        $places = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $places[] = PlaceDefinition::fromArray($row);
        }
        if ([] === $places) {
            throw new RuntimeException(sprintf('No places in %s.', $file));
        }
        foreach ($places as $definition) {
            if ('' === $plz || $definition->plz === $plz) {
                return $definition;
            }
        }

        throw new RuntimeException(sprintf('PLZ %s not found in %s.', $plz, $file));
    }

    /**
     * @param string $placesFile path to the places file; empty uses the app.city.* defaults
     */
    public function load(string $placesFile, string $plz): PlaceDefinition
    {
        return '' === $placesFile ? $this->default() : $this->fromFile($placesFile, $plz);
    }
}
