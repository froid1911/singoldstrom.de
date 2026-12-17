<?php

declare(strict_types=1);

namespace App\Enum;

/** Neigungsklasse laut MaStR */
enum TiltClass: string
{
    case Below20 = '<20';
    case From20To40 = '20-40';
    case From40To60 = '40-60';
    case Above60 = '>60';
    case Facade = 'facade';
    case Unknown = 'unknown';
}
