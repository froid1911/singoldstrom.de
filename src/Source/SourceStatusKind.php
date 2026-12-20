<?php

declare(strict_types=1);

namespace App\Source;

enum SourceStatusKind: string
{
    case Import = 'import';
    case Prices = 'prices';
    case EvShare = 'ev-share';
    case ReferenceYear = 'reference-year';
}
