<?php

declare(strict_types=1);

namespace App\DependencyInjection;

/**
 * Validates municipalities, equivalents, CO2 metadata and explicit consumption overrides.
 */
final class SourceConfigValidator
{
    /**
     * @param array<string, mixed> $parameters
     */
    public static function validate(array $parameters): void
    {
        MunicipalityConfigValidator::validate($parameters);
        EquivalentConfigValidator::validate($parameters);
        Co2OverrideConfigValidator::validate($parameters);
    }
}
