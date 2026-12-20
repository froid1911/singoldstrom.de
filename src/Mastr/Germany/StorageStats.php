<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

use App\Api\UnitLifetime;
use App\Enum\UnitStatus;
use App\Mastr\CatalogMapper;
use App\Mastr\XmlElementStream;

/**
 * Accumulated storage unit figures of one postal code.
 */
final class StorageStats
{
    public float $kwh = 0.0;
    public float $kw = 0.0;
    public int $units = 0;
    /** @var array<int, ValuePair> */
    public array $operatingByYear = [];
    /** @var array<int, BuildoutEvent> */
    public array $buildout = [];

    /**
     * @param array<string, string> $fields
     */
    public function add(array $fields, CatalogMapper $mapper, float $capacityKwh): void
    {
        $status = $mapper->status($fields['EinheitBetriebsstatus'] ?? null);
        $powerKw = XmlElementStream::float($fields, 'Bruttoleistung') ?? 0.0;
        $commissioned = XmlElementStream::date($fields['Inbetriebnahmedatum'] ?? null);
        $decommissioned = XmlElementStream::date($fields['DatumEndgueltigeStilllegung'] ?? null);
        $year = null === $commissioned ? null : (int) $commissioned->format('Y');

        $lifetime = UnitLifetime::of($status, $commissioned, $decommissioned);
        if (null !== $lifetime && null !== $year) {
            ($this->buildout[$year] ??= new BuildoutEvent())->add($capacityKwh);
            if (null !== $lifetime->to) {
                ($this->buildout[(int) $lifetime->to->format('Y')] ??= new BuildoutEvent())->remove($capacityKwh);
            }
        }
        if (UnitStatus::Operating !== $status) {
            return;
        }
        $this->kwh += $capacityKwh;
        $this->kw += $powerKw;
        ++$this->units;
        if (null !== $year) {
            ($this->operatingByYear[$year] ??= new ValuePair())->add($capacityKwh);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'operating' => [
                'kwh' => round($this->kwh, 1),
                'kw' => round($this->kw, 1),
                'units' => $this->units,
            ],
            'operatingByYear' => StatsFormat::pairs($this->operatingByYear, 'kwh'),
            'buildout' => StatsFormat::buildout($this->buildout, 'Kwh'),
        ];
    }
}
