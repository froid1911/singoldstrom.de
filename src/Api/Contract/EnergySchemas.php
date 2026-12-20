<?php

declare(strict_types=1);

namespace App\Api\Contract;

/**
 * Aggregates the energy-domain schema groups for ApiContract.
 */
final class EnergySchemas
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            ...DashboardSchemas::definitions(),
            ...BuildoutSchemas::definitions(),
            ...MetaSchemas::definitions(),
        ];
    }
}
