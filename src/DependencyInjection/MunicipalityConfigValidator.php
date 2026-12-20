<?php

declare(strict_types=1);

namespace App\DependencyInjection;

use InvalidArgumentException;

/**
 * Validates configured E-car share municipalities.
 */
final class MunicipalityConfigValidator
{
    /**
     * @param array<string, mixed> $parameters
     */
    public static function validate(array $parameters): void
    {
        $municipalities = $parameters['app.ev_share.municipalities'] ?? null;
        if (!is_array($municipalities)) {
            throw new InvalidArgumentException('Parameter "app.ev_share.municipalities" must be a list.');
        }
        foreach ($municipalities as $row) {
            if (!is_array($row) || !is_string($row['ags'] ?? null) || !is_string($row['name'] ?? null)) {
                throw new InvalidArgumentException('Each municipality needs string ags and name.');
            }
        }
    }
}
