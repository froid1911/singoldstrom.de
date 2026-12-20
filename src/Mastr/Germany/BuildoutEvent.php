<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

/**
 * Additions and removals of one year.
 */
final class BuildoutEvent
{
    public float $added = 0.0;
    public int $addedUnits = 0;
    public float $removed = 0.0;
    public int $removedUnits = 0;

    public function add(float $value): void
    {
        $this->added += $value;
        ++$this->addedUnits;
    }

    public function remove(float $value): void
    {
        $this->removed += $value;
        ++$this->removedUnits;
    }
}
