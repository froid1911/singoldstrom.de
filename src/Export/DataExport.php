<?php

declare(strict_types=1);

namespace App\Export;

use App\Api\BuildoutProvider;
use App\Api\Dto\BuildoutYearDto;
use App\Api\EvShareProvider;
use App\Api\LocalTime;
use App\Api\SegmentProvider;
use App\Entity\Place;
use App\Repository\DailyGenerationRepository;

/**
 * Aggregated CSV downloads for /daten. Never single units. Own estimates are CC BY 4.0; files that only reshape
 * MaStR or KBA data keep their dl-de/by-2-0 licence.
 */
final readonly class DataExport
{
    public const array NAMES = ['tagesertraege', 'zubau', 'nutzungsbereiche', 'e-auto-anteil'];
    private const string CC_BY = 'https://creativecommons.org/licenses/by/4.0/';
    private const string DL_DE_BY = 'https://www.govdata.de/dl-de/by-2-0';

    public function __construct(
        private DailyGenerationRepository $days,
        private BuildoutProvider $buildout,
        private SegmentProvider $segments,
        private EvShareProvider $evShare,
        private LocalTime $time,
    ) {}

    /**
     * @return array{body: string, license: string}|null null for an unknown name
     */
    public function csv(string $name, Place $place): ?array
    {
        return match ($name) {
            'tagesertraege' => ['body' => $this->daily($place), 'license' => self::CC_BY],
            'zubau' => ['body' => $this->buildoutCsv($place), 'license' => self::DL_DE_BY],
            'nutzungsbereiche' => ['body' => $this->segmentsCsv($place), 'license' => self::DL_DE_BY],
            'e-auto-anteil' => ['body' => $this->evShareCsv($place), 'license' => self::DL_DE_BY],
            default => null,
        };
    }

    private function daily(Place $place): string
    {
        $rows = [];
        foreach ($this->days->findUntil($place, $this->time->today()) as $day) {
            $rows[] = [
                $day->day->format('Y-m-d'),
                round($day->energyKwh, 1),
                round($day->peakKw, 1),
                $day->greenMinutes,
                $day->corrected,
            ];
        }

        return CsvWriter::write(['day', 'energy_kwh', 'peak_kw', 'green_minutes', 'satellite_corrected'], $rows);
    }

    private function buildoutCsv(Place $place): string
    {
        $rows = array_map(static fn(BuildoutYearDto $year): array => [
            $year->year,
            $year->addedUnits,
            $year->cumulativeUnits,
            round($year->addedKwp, 1),
            round($year->cumulativeKwp, 1),
            round($year->addedStorageKwh, 1),
            round($year->cumulativeStorageKwh, 1),
        ], $this->buildout->years($place));

        return CsvWriter::write([
            'year',
            'added_units',
            'cumulative_units',
            'added_kwp',
            'cumulative_kwp',
            'added_storage_kwh',
            'cumulative_storage_kwh',
        ], $rows);
    }

    private function segmentsCsv(Place $place): string
    {
        $segments = $this->segments->segments($place);
        $rows = [];
        /** @var array<string, list<array{key: string, kwp: float, units: int, share: float}>> $groups */
        $groups = ['usage' => $segments->usage, 'location' => $segments->location];
        foreach (['usage', 'location'] as $group) {
            foreach ($groups[$group] as $segment) {
                $rows[] = [
                    $group,
                    $segment['key'],
                    $segment['units'],
                    round($segment['kwp'], 1),
                    round($segment['share'], 4),
                ];
            }
        }

        return CsvWriter::write(['group', 'segment', 'units', 'kwp', 'share'], $rows);
    }

    private function evShareCsv(Place $place): string
    {
        $rows = [];
        /** @var list<array{ags: string, name: string, points: list<array{period: string, share: float}>}> $series */
        $series = $this->evShare->evShare($place)->series;
        foreach ($series as $entry) {
            foreach ($entry['points'] as $point) {
                $rows[] = [$entry['name'], $entry['ags'], $point['period'], $point['share']];
            }
        }

        return CsvWriter::write(['municipality', 'ags', 'reported_at', 'ev_share_percent'], $rows);
    }
}
