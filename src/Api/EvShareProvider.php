<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\Place;
use App\Enum\ImportType;
use App\EvShare\EvShareUpdater;
use App\Repository\EvShareRepository;
use App\Repository\ImportRunRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Electric car share per configured municipality (KBA), in config order; the first municipality is the city itself.
 */
final readonly class EvShareProvider
{
    /**
     * @param list<array{ags: string, name: string}> $municipalities
     */
    public function __construct(
        private EvShareRepository $rows,
        private ImportRunRepository $importRuns,
        private EvShareUpdater $updater,
        #[Autowire('%app.ev_share.municipalities%')]
        private array $municipalities,
    ) {}

    /**
     * @return array{series: list<array{ags: string, name: string, points: list<array{period: string, share: float}>}>, fetchedAt: ?string, primaryAgs: ?string}
     */
    public function evShare(Place $place): array
    {
        $this->updater->ensureForPlace($place);
        $points = [];
        $names = [];
        foreach ($this->rows->findAllOrdered() as $row) {
            $points[$row->ags][] = ['period' => $row->period->format('Y-m'), 'share' => $row->sharePercent];
            $names[$row->ags] = $row->municipality;
        }
        $run = $this->importRuns->findLatestSuccessful(ImportType::EvShare);
        $fetchedAt = $run?->finishedAt ?? $run?->startedAt ?? $this->rows->latestFetchedAt();

        [$series, $primaryAgs] = match (true) {
            $place->isDefault => [
                array_map(static fn(array $municipality): array => [
                    'ags' => $municipality['ags'],
                    'name' => $municipality['name'],
                    'points' => $points[$municipality['ags']] ?? [],
                ], $this->municipalities),
                $this->municipalities[0]['ags'] ?? null,
            ],
            null !== $place->municipalityKey => [
                [[
                    'ags' => $place->municipalityKey,
                    'name' => $names[$place->municipalityKey] ?? $place->name,
                    'points' => $points[$place->municipalityKey] ?? [],
                ]],
                $place->municipalityKey,
            ],
            default => [[], null],
        };

        return [
            'series' => $series,
            'fetchedAt' => $fetchedAt?->format('Y-m-d'),
            'primaryAgs' => $primaryAgs,
        ];
    }
}
