<?php

declare(strict_types=1);

namespace App\Consumption;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Loads the bundled Destatis population file and exposes its source metadata. Kept separate from the place lookup
 * so each class stays small.
 */
final class PopulationFile
{
    /** @var array<string, mixed>|null */
    private ?array $data = null;

    private bool $loaded = false;

    public function __construct(
        #[Autowire('%kernel.project_dir%/resources/consumption/population.json')]
        private readonly string $file,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function data(): ?array
    {
        if ($this->loaded) {
            return $this->data;
        }
        $this->loaded = true;
        $json = is_file($this->file) ? file_get_contents($this->file) : false;
        if (false === $json) {
            return null;
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return null;
        }
        /** @var array<string, mixed> $decoded */
        return $this->data = $decoded;
    }

    /**
     * @return array{name: string, publisher: string, url: string, license: string, populationAsOf: string}|null
     */
    public function source(): ?array
    {
        $source = $this->data()['source'] ?? null;
        if (!is_array($source)) {
            return null;
        }
        $name = $source['name'] ?? null;
        $publisher = $source['publisher'] ?? null;
        $url = $source['url'] ?? null;
        $license = $source['license'] ?? null;
        $populationAsOf = $source['populationAsOf'] ?? null;
        if (!is_string($name) || !is_string($publisher) || !is_string($url) || !is_string($license)) {
            return null;
        }

        return [
            'name' => $name,
            'publisher' => $publisher,
            'url' => $url,
            'license' => $license,
            'populationAsOf' => is_string($populationAsOf) ? $populationAsOf : '',
        ];
    }
}
