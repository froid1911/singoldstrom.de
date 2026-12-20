<?php

declare(strict_types=1);

namespace App\Source;

enum SourceHealthKind: string
{
    case Import = 'import';
    case Irradiance = 'irradiance';
    case Prices = 'prices';
    case EvShare = 'ev-share';
}
