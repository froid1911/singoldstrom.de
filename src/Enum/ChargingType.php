<?php

declare(strict_types=1);

namespace App\Enum;

enum ChargingType: string
{
    case Normal = 'normal';
    case Fast = 'fast';
}
