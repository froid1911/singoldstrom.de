<?php

declare(strict_types=1);

namespace App\Place;

use App\Entity\Place;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Resolves the "?plz=" query parameter of public API requests into a Place. Without the parameter the default place
 * (Schwabmünchen) is used, so all existing endpoints and clients keep working.
 */
final readonly class PlaceRequest
{
    public function __construct(
        private PlaceResolver $resolver,
        private PlaceRefresher $refresher,
    ) {}

    /**
     * Returns a Place, or a JSON error response (400 invalid format, 404 unknown/unresolvable postal code,
     * 503 geocoder unreachable).
     */
    public function resolve(Request $request): Place|JsonResponse
    {
        $area = trim($request->query->getString('area'));
        if ('' !== $area) {
            if (1 !== preg_match('/^[a-z0-9-]{2,64}$/', $area)) {
                return new JsonResponse(['error' => 'Parameter "area" must be a valid area key.'], 400);
            }
            try {
                $place = $this->resolver->findOrCreateArea($area);
            } catch (GeocodingFailed $exception) {
                return new JsonResponse(['error' => $exception->getMessage()], 503);
            }
            if (null === $place) {
                return new JsonResponse(['error' => sprintf('Gebiet "%s" wurde nicht gefunden.', $area)], 404);
            }
            $this->refresher->ensure($place);

            return $place;
        }
        $plz = trim($request->query->getString('plz'));
        if ('' === $plz) {
            return $this->resolver->defaultPlace();
        }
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

        return $place;
    }
}
