<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Cached MaStR aggregate of a region (Deutschland, Bundesland, Kreis/Stadt, Berliner Bezirk), lazily summed from the
 * per-postal-code rows in place_aggregate and cleared whenever a new nationwide import replaces them.
 */
#[ORM\Entity]
#[ORM\Table(name: 'region_aggregate')]
class RegionAggregate
{
    #[ORM\Id]
    #[ORM\Column(length: 64)]
    public private(set) string $regionKey;

    /** @var array<string, mixed> */
    #[ORM\Column(type: Types::JSON)]
    public private(set) array $data;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public private(set) DateTimeImmutable $importedAt;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(string $regionKey, array $data, DateTimeImmutable $importedAt)
    {
        $this->regionKey = $regionKey;
        $this->data = $data;
        $this->importedAt = $importedAt;
    }
}
