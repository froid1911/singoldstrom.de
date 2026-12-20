<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

/**
 * Accumulated value (kWp or kWh) and unit count.
 */
final class ValuePair
{
    public float $value = 0.0;
    public int $units = 0;

    public function add(float $value): void
    {
        $this->value += $value;
        ++$this->units;
    }
}
