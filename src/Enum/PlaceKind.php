<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Art eines Orts: eine einzelne Postleitzahl oder ein Gebiet aus mehreren Postleitzahlen.
 */
enum PlaceKind: string
{
    case Plz = 'plz';
    case Country = 'country';
    case State = 'state';
    case Kreis = 'kreis';
    case City = 'city';
    case District = 'district';

    public function isArea(): bool
    {
        return self::Plz !== $this;
    }
}
