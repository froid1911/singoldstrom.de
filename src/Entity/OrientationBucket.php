<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\OrientationBucketRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Installed capacity per module plane, rebuilt after every MaStR import.
 * The estimation fetches irradiance once per bucket.
 */
#[ORM\Entity(repositoryClass: OrientationBucketRepository::class)]
#[ORM\Table(name: 'orientation_bucket')]
#[ORM\UniqueConstraint(name: 'uniq_orientation_bucket_plane', columns: [
    'place_id',
    'azimuth_deg',
    'tilt_deg',
    'factor',
])]
class OrientationBucket
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Place::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        public private(set) Place $place,
        #[ORM\Column]
        public private(set) int $azimuthDeg,
        #[ORM\Column]
        public private(set) int $tiltDeg,
        #[ORM\Column(type: Types::FLOAT)]
        public private(set) float $factor,
        #[ORM\Column(type: Types::FLOAT)]
        public private(set) float $totalKwp,
        #[ORM\Column]
        public private(set) int $unitCount,
    ) {}
}
