<?php

declare(strict_types=1);

namespace App\Enum;

/** Nutzungsbereich laut MaStR */
enum PvUsage: string
{
    case Household = 'household';
    case Commercial = 'commercial';
    case Industry = 'industry';
    case Agriculture = 'agriculture';
    case Public = 'public';
    case Other = 'other';
    case Unknown = 'unknown';
}
