<?php

declare(strict_types=1);

namespace App\Controller\Internal;

use App\Place\GeocodingFailed;
use App\Place\PlaceResolver;
use App\Source\Sync\SourceSyncRunner;
use JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Generic entry point for push and pull syncs. Sources only need a descriptor and a tagged sync handler.
 */
final readonly class SourceSyncController
{
    public function __construct(
        private SourceSyncRunner $runner,
        private PlaceResolver $places,
    ) {}

    #[Route('/api/internal/source/{key}/sync', name: 'internal_source_sync', methods: ['POST'])]
    public function sync(string $key, Request $request): JsonResponse
    {
        if (1 !== preg_match('/^[A-Za-z0-9-]{2,64}$/', $key)) {
            return self::failure('Invalid source key.', 400);
        }
        $plz = trim($request->query->getString('plz'));
        if ('' !== $plz && 1 !== preg_match('/^\d{5}$/', $plz)) {
            return self::failure('Parameter "plz" must be a 5-digit German postal code.', 400);
        }
        try {
            $place = '' === $plz ? $this->places->defaultPlace() : $this->places->findOrCreate($plz);
        } catch (GeocodingFailed $exception) {
            return self::failure($exception->getMessage(), 400);
        }
        if (null === $place) {
            return self::failure(sprintf('PLZ %s wurde nicht gefunden.', $plz), 404);
        }
        $rawBody = $request->getContent();
        $payload = self::decode($rawBody, $request);
        if (
            '' !== $rawBody
            && null === $payload
            && str_contains(strtolower((string) $request->headers->get('Content-Type')), 'application/json')
        ) {
            return self::failure('Body must be a JSON object.', 400);
        }
        $result = $this->runner->sync($key, $place, $payload, '' === $rawBody ? null : $rawBody, [
            'scope' => $request->query->getString('scope', 'place'),
            'mode' => $request->query->getString('mode', ''),
            'force' => $request->query->getBoolean('force'),
            'gzip' =>
                str_starts_with($rawBody, "\x1f\x8b")
                    || 'gzip' === strtolower((string) $request->headers->get('Content-Encoding')),
            'chunk' => max(0, $request->query->getInt('chunk')),
            'chunks' => max(1, $request->query->getInt('chunks', 1)),
            'total' => $request->query->getInt('total') > 0 ? $request->query->getInt('total') : null,
        ]);

        return new JsonResponse(
            [
                'status' => $result->success ? 'success' : 'failed',
                'rowCount' => $result->rowCount,
                'message' => $result->message,
            ],
            $result->success ? 200 : 422,
        );
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private static function decode(string $rawBody, Request $request): ?array
    {
        if ('' === $rawBody) {
            return null;
        }
        if (
            str_starts_with($rawBody, "\x1f\x8b")
            || 'gzip' === strtolower((string) $request->headers->get('Content-Encoding'))
        ) {
            $decoded = gzdecode($rawBody);
            if (false === $decoded) {
                return null;
            }
            $rawBody = $decoded;
        }
        try {
            $data = json_decode($rawBody, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    private static function failure(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['status' => 'failed', 'rowCount' => 0, 'message' => $message], $status);
    }
}
