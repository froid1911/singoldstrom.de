<?php

declare(strict_types=1);

namespace App\Enum;

/** Hauptausrichtung laut MaStR */
enum Orientation: string
{
    case North = 'N';
    case NorthEast = 'NE';
    case East = 'E';
    case SouthEast = 'SE';
    case South = 'S';
    case SouthWest = 'SW';
    case West = 'W';
    case NorthWest = 'NW';
    case EastWest = 'EW';
    case Tracked = 'tracked';
    case Unknown = 'unknown';
}
