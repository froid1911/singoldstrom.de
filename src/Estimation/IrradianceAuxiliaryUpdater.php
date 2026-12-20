<?php

declare(strict_types=1);

namespace App\Estimation;

use App\Daily\DailyGenerationBuilder;
use App\Entity\Place;
use App\Grid\GridSignalUpdater;
use App\Market\MarketDayUpdater;

/**
 * Runs the updates that follow an irradiance run: grid signals, market values and recent daily figures.
 */
final readonly class IrradianceAuxiliaryUpdater
{
    public function __construct(
        private GridSignalUpdater $grid,
        private MarketDayUpdater $market,
        private DailyGenerationBuilder $daily,
    ) {}

    /** @return string suffix for the import run message */
    public function update(Place $place): string
    {
        // Grid signals do not depend on the irradiance: fetched even if Open-Meteo failed, and never fail the run
        $grid = $this->grid->updateIfDue($place);
        $suffix = '' === $grid ? '' : ', ' . $grid;
        // Market value after the grid signals, so new prices count at once; it never fails the run either
        $suffix .= ', ' . $this->market->update($place);
        // Daily figures last: they read the estimates just stored; never fail the run either
        $suffix .= ', ' . $this->daily->updateRecent($place);

        return $suffix;
    }
}
