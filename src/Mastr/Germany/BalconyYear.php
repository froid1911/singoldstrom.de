<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

/**
 * Added balcony devices and their capacity in one commissioning year.
 */
final class BalconyYear
{
    public int $added = 0;
    public float $kwp = 0.0;

    public function add(float $kwp): void
    {
        ++$this->added;
        $this->kwp += $kwp;
    }
}
