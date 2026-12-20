<?php

declare(strict_types=1);

namespace App\Controller\Internal;

use App\Entity\Place;
use App\Place\PlaceDefinition;
use App\Place\PlaceResolver;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Place definitions for the GitHub Actions import workflows (places file). Protected by the import token
 * (InternalTokenSubscriber).
 */
final readonly class PlacesController
{
    public function __construct(
        private PlaceResolver $places,
    ) {}

    #[Route('/api/internal/places', name: 'internal_places', methods: ['GET'])]
    public function places(): JsonResponse
    {
        $response = new JsonResponse();
        $response->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | JSON_PRESERVE_ZERO_FRACTION);

        return $response->setData([
            'places' => array_map(static fn(Place $place): array => PlaceDefinition::fromPlace(
                $place,
            )->toArray(), $this->places->all()),
        ]);
    }
}
