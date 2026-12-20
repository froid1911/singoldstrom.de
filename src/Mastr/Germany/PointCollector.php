<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

use App\Enum\PvLocation;
use App\Enum\UnitStatus;
use App\Mastr\CatalogMapper;
use App\Mastr\XmlElementStream;
use App\Plants\PlantKind;

/**
 * Collects all operating units with public coordinates and applies the plant map display rule (organisation or
 * always-shown kind, no excluded operator names) after looking up the operators.
 */
final class PointCollector
{
    /** @var list<array{0: string, 1: string, 2: string, 3: float, 4: float, 5: float, 6: ?float, 7: ?string, 8: string}> */
    private array $candidates = [];

    /** @var array<string, true> */
    private array $operators = [];

    /**
     * @param array<string, string> $fields
     */
    public function addSolar(array $fields, CatalogMapper $mapper): void
    {
        if (UnitStatus::Operating !== $mapper->status($fields['EinheitBetriebsstatus'] ?? null)) {
            return;
        }
        $location = $mapper->location($fields['ArtDerSolaranlage'] ?? $fields['Lage'] ?? null);
        $kind = PvLocation::Ground === $location ? PlantKind::PvGround : PlantKind::PvRoof;
        $this->offer($fields, $kind, XmlElementStream::float($fields, 'Bruttoleistung') ?? 0.0, null);
    }

    /**
     * @param array<string, string> $fields
     */
    public function addStorage(array $fields, CatalogMapper $mapper, float $capacityKwh): void
    {
        if (UnitStatus::Operating !== $mapper->status($fields['EinheitBetriebsstatus'] ?? null)) {
            return;
        }
        $this->offer(
            $fields,
            PlantKind::Storage,
            XmlElementStream::float($fields, 'Bruttoleistung') ?? 0.0,
            $capacityKwh,
        );
    }

    /**
     * @param array<string, string> $fields
     */
    public function addHydro(array $fields, CatalogMapper $mapper): void
    {
        if (UnitStatus::Operating !== $mapper->status($fields['EinheitBetriebsstatus'] ?? null)) {
            return;
        }
        $this->offer($fields, PlantKind::Hydro, XmlElementStream::float($fields, 'Bruttoleistung') ?? 0.0, null);
    }

    /**
     * @return list<string>
     */
    public function operatorNumbers(): array
    {
        return array_keys($this->operators);
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: float, 4: float, 5: float, 6: ?float, 7: ?string, 8: string}>
     */
    public function candidates(): array
    {
        return $this->candidates;
    }

    /**
     * @param array<string, string> $fields
     */
    private function offer(array $fields, PlantKind $kind, float $kw, ?float $kwh): void
    {
        $lat = XmlElementStream::float($fields, 'Breitengrad');
        $lon = XmlElementStream::float($fields, 'Laengengrad');
        $plz = trim($fields['Postleitzahl'] ?? '');
        $number = $fields['EinheitMastrNummer'] ?? '';
        if (null === $lat || null === $lon || 1 !== preg_match('/^\d{5}$/', $plz) || '' === $number) {
            return;
        }
        $operatorNumber = $fields['AnlagenbetreiberMastrNummer'] ?? '';
        if ('' !== $operatorNumber) {
            $this->operators[$operatorNumber] = true;
        }
        $this->candidates[] = [
            $plz,
            $number,
            $kind->value,
            $lat,
            $lon,
            $kw,
            $kwh,
            XmlElementStream::date($fields['Inbetriebnahmedatum'] ?? null)?->format('Y-m'),
            $operatorNumber,
        ];
    }
}
