<?php

declare(strict_types=1);

namespace App\Enum;

/** Neigungsklasse laut MaStR-Katalog „HauptausrichtungNeigungswinkel“ */
enum TiltClass: string
{
    case Horizontal = '<5';
    case From5To20 = '5-20';
    case From21To40 = '21-40';
    case From41To60 = '41-60';
    case From61To89 = '61-89';
    case Vertical = '90';
    case Tracked = 'tracked';
    case Unknown = 'unknown';
}
