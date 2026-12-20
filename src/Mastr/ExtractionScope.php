<?php

declare(strict_types=1);

namespace App\Mastr;

use App\Entity\Place;
use App\Place\PlaceDefinition;

/**
 * Municipality matching and district naming for one place: the filter decides which MaStR units belong to the place,
 * the resolver turns the "Ort" field into a district name relative to the place name.
 */
final readonly class ExtractionScope
{
    public function __construct(
        public MunicipalityFilter $filter,
        public DistrictResolver $districts,
    ) {}

    public static function forPlace(Place $place): self
    {
        return new self(
            new MunicipalityFilter($place->municipalityKey, $place->postalCodes),
            new DistrictResolver($place->name),
        );
    }

    public static function fromDefinition(PlaceDefinition $definition): self
    {
        return new self(
            new MunicipalityFilter($definition->municipalityKey, $definition->postalCodes),
            new DistrictResolver($definition->name),
        );
    }
}
