<?php

declare(strict_types=1);

namespace App\Mastr\Germany;

use App\Api\UnitLifetime;
use App\Enum\Orientation;
use App\Enum\PvLocation;
use App\Enum\PvUsage;
use App\Enum\TiltClass;
use App\Enum\UnitStatus;
use App\Estimation\OrientationMapper;
use App\Mastr\CatalogMapper;
use App\Mastr\XmlElementStream;
use DateTimeImmutable;

/**
 * Accumulated solar unit figures of one postal code.
 */
final class SolarStats
{
    public float $kwp = 0.0;
    public int $units = 0;
    public float $fallbackKwp = 0.0;
    /** @var array<int, ValuePair> */
    public array $operatingByYear = [];
    /** @var array<int, BuildoutEvent> */
    public array $buildout = [];
    /** @var array<string, ValuePair> */
    public array $usage = [];
    /** @var array<string, ValuePair> */
    public array $location = [];
    public int $balconyUnits = 0;
    public float $balconyKwp = 0.0;
    /** @var array<int, BalconyYear> */
    public array $balconyByYear = [];
    /** @var array<int, int> */
    public array $balconyOperatingByYear = [];
    /** @var array<string, Bucket> */
    public array $buckets = [];

    /**
     * @param array<string, string> $fields
     */
    public function add(array $fields, CatalogMapper $mapper, OrientationMapper $orientations): void
    {
        $status = $mapper->status($fields['EinheitBetriebsstatus'] ?? null);
        $gross = XmlElementStream::float($fields, 'Bruttoleistung') ?? 0.0;
        $location = $mapper->location($fields['ArtDerSolaranlage'] ?? $fields['Lage'] ?? null);
        $orientation = $mapper->orientation($fields['Hauptausrichtung'] ?? null);
        $tilt = $mapper->tilt($fields['HauptausrichtungNeigungswinkel'] ?? null);
        $usage = $mapper->usage($fields['Nutzungsbereich'] ?? null);
        $commissioned = XmlElementStream::date($fields['Inbetriebnahmedatum'] ?? null);
        $decommissioned = XmlElementStream::date($fields['DatumEndgueltigeStilllegung'] ?? null);
        $year = null === $commissioned ? null : (int) $commissioned->format('Y');

        $this->bookLifetime($status, $location, $gross, $commissioned, $decommissioned, $year);
        if (UnitStatus::Operating !== $status) {
            return;
        }
        $this->addOperating($location, $orientation, $tilt, $usage, $gross, $year, $orientations);
    }

    private function bookLifetime(
        UnitStatus $status,
        PvLocation $location,
        float $gross,
        ?DateTimeImmutable $commissioned,
        ?DateTimeImmutable $decommissioned,
        ?int $year,
    ): void {
        $lifetime = UnitLifetime::of($status, $commissioned, $decommissioned);
        if (null === $lifetime || null === $year) {
            return;
        }
        $this->buildout[$year] ??= new BuildoutEvent();
        $this->buildout[$year]->add($gross);
        if (null !== $lifetime->to) {
            $toYear = (int) $lifetime->to->format('Y');
            $this->buildout[$toYear] ??= new BuildoutEvent();
            $this->buildout[$toYear]->remove($gross);
        }
        if (PvLocation::Balcony === $location) {
            $this->balconyByYear[$year] ??= new BalconyYear();
            $this->balconyByYear[$year]->add($gross);
        }
    }

    private function addOperating(
        PvLocation $location,
        Orientation $orientation,
        TiltClass $tilt,
        PvUsage $usage,
        float $gross,
        ?int $year,
        OrientationMapper $orientations,
    ): void {
        $this->kwp += $gross;
        ++$this->units;
        if ($orientations->isFallback($orientation, $tilt)) {
            $this->fallbackKwp += $gross;
        }
        if (null !== $year) {
            ($this->operatingByYear[$year] ??= new ValuePair())->add($gross);
        }
        ($this->usage[$usage->value] ??= new ValuePair())->add($gross);
        ($this->location[$location->value] ??= new ValuePair())->add($gross);
        foreach ($orientations->planes($orientation, $tilt) as $plane) {
            $key = $plane->key();
            ($this->buckets[$key] ??= new Bucket($plane->azimuth, $plane->tilt, $plane->factor))->add(
                $gross * $plane->weight,
            );
        }
        if (PvLocation::Balcony === $location) {
            ++$this->balconyUnits;
            $this->balconyKwp += $gross;
            if (null !== $year) {
                $this->balconyOperatingByYear[$year] = ($this->balconyOperatingByYear[$year] ?? 0) + 1;
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $buckets = [];
        ksort($this->buckets);
        foreach ($this->buckets as $bucket) {
            $buckets[] = [
                'azimuthDeg' => $bucket->azimuth,
                'tiltDeg' => $bucket->tilt,
                'factor' => $bucket->factor,
                'totalKwp' => round($bucket->kwp, 1),
                'unitCount' => $bucket->units,
            ];
        }
        $balconyOperating = [];
        ksort($this->balconyOperatingByYear);
        foreach ($this->balconyOperatingByYear as $year => $count) {
            $balconyOperating[(string) $year] = $count;
        }

        return [
            'operating' => [
                'kwp' => round($this->kwp, 1),
                'units' => $this->units,
                'fallbackKwp' => round($this->fallbackKwp, 1),
            ],
            'operatingByYear' => StatsFormat::pairs($this->operatingByYear, 'kwp'),
            'buildout' => StatsFormat::buildout($this->buildout, 'Kwp'),
            'usage' => StatsFormat::pairsString($this->usage, 'kwp'),
            'location' => StatsFormat::pairsString($this->location, 'kwp'),
            'balcony' => [
                'operating' => ['units' => $this->balconyUnits, 'kwp' => round($this->balconyKwp, 1)],
                'byYear' => StatsFormat::balconyYears($this->balconyByYear),
                'operatingByYear' => $balconyOperating,
            ],
            'buckets' => $buckets,
        ];
    }
}
