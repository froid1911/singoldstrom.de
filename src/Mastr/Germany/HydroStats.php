<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

use App\Enum\UnitStatus;
use App\Mastr\CatalogMapper;
use App\Mastr\XmlElementStream;

/**
 * Accumulated hydropower figures of one postal code.
 */
final class HydroStats
{
    public float $kw = 0.0;
    public int $units = 0;

    /**
     * @param array<string, string> $fields
     */
    public function add(array $fields, CatalogMapper $mapper): void
    {
        if (UnitStatus::Operating !== $mapper->status($fields['EinheitBetriebsstatus'] ?? null)) {
            return;
        }
        $this->kw += XmlElementStream::float($fields, 'Bruttoleistung') ?? 0.0;
        ++$this->units;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'operating' => ['kw' => round($this->kw, 1), 'units' => $this->units],
        ];
    }
}
