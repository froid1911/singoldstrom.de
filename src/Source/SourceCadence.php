<?php

declare(strict_types=1);

namespace App\Source;

enum SourceCadence: string
{
    case Minutes15 = '15-minutes';
    case Hourly = 'hourly';
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Quarterly = 'quarterly';
    case Static = 'static';
    case AdHoc = 'ad-hoc';
}
