<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PlaceAggregateRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Nationwide MaStR aggregates for one postal code, written by the weekly import (app:mastr:aggregate). Places with
 * own imported units (the default place and explicitly extracted places) use the unit tables instead.
 */
#[ORM\Entity(repositoryClass: PlaceAggregateRepository::class)]
#[ORM\Table(name: 'place_aggregate')]
class PlaceAggregate
{
    #[ORM\Id]
    #[ORM\Column(length: 5)]
    public private(set) string $plz;

    /** @var array<string, mixed> */
    #[ORM\Column(type: Types::JSON)]
    public private(set) array $data;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public private(set) DateTimeImmutable $importedAt;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(string $plz, array $data, DateTimeImmutable $importedAt)
    {
        $this->plz = $plz;
        $this->data = $data;
        $this->importedAt = $importedAt;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function replace(array $data, DateTimeImmutable $importedAt): void
    {
        $this->data = $data;
        $this->importedAt = $importedAt;
    }
}
