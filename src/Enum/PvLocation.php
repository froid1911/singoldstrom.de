<?php

declare(strict_types=1);

namespace App\Enum;

/** Lage der Solaranlage */
enum PvLocation: string
{
    case Building = 'building';
    case Ground = 'ground';
    case Balcony = 'balcony';
    case Other = 'other';
}
