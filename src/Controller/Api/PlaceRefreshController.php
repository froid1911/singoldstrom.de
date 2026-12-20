<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Place\GeocodingFailed;
use App\Place\PlaceRefresher;
use App\Place\PlaceResolver;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Explicit preparation endpoint for first visits of aggregate places. Keeps expensive refreshes out of read requests
 * and lets the frontend await preparation before loading dashboard endpoints.
 */
final readonly class PlaceRefreshController
{
    public function __construct(
        private PlaceResolver $resolver,
        private PlaceRefresher $refresher,
    ) {}

    #[Route('/api/places/{plz}/refresh', name: 'api_place_refresh', methods: ['POST'])]
    public function place(string $plz): JsonResponse
    {
        if (1 !== preg_match('/^\d{5}$/', $plz)) {
            return new JsonResponse(['error' => 'Parameter "plz" must be a 5-digit German postal code.'], 400);
        }
        try {
            $place = $this->resolver->findOrCreate($plz);
        } catch (GeocodingFailed $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], 503);
        }
        if (null === $place) {
            return new JsonResponse(['error' => sprintf('PLZ %s wurde nicht gefunden.', $plz)], 404);
        }
        $this->refresher->ensure($place);

        return new JsonResponse(['status' => 'ok']);
    }

    #[Route('/api/areas/{key}/refresh', name: 'api_area_refresh', methods: ['POST'])]
    public function area(string $key): JsonResponse
    {
        if (1 !== preg_match('/^[a-z0-9-]{2,64}$/', $key)) {
            return new JsonResponse(['error' => 'Parameter "key" must be a valid area key.'], 400);
        }
        try {
            $place = $this->resolver->findOrCreateArea($key);
        } catch (GeocodingFailed $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], 503);
        }
        if (null === $place) {
            return new JsonResponse(['error' => sprintf('Gebiet "%s" wurde nicht gefunden.', $key)], 404);
        }
        $this->refresher->ensure($place);

        return new JsonResponse(['status' => 'ok']);
    }
}
