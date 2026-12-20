<?php

declare(strict_types=1);

namespace App\Import;

use App\Entity\Place;

/**
 * The payloads written by app:mastr:extract / app:charging:extract name their PLZ; refuse to import one for another
 * place.
 */
final class PayloadPlace
{
    /**
     * @param array<array-key, mixed> $payload
     */
    public static function assert(array $payload, Place $place): void
    {
        $meta = $payload['meta'] ?? null;
        $plz = is_array($meta) && is_string($meta['plz'] ?? null) ? $meta['plz'] : null;
        if (null !== $plz && $plz !== $place->plz) {
            throw new ImportRejectedException(sprintf('Payload is for PLZ %s, not for %s.', $plz, $place->plz));
        }
    }
}
