<?php

declare(strict_types=1);

namespace App\Api\Contract;

use JsonException;

/**
 * Renders the canonical contract as deterministically formatted OpenAPI JSON.
 */
final class OpenApiGenerator
{
    /**
     * @throws JsonException
     */
    public static function generate(): string
    {
        return (
            json_encode(
                ApiContract::document(),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            ) . "\n"
        );
    }
}
