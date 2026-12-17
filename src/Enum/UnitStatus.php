<?php

declare(strict_types=1);

namespace App\Enum;

/** Betriebsstatus einer MaStR-Einheit */
enum UnitStatus: string
{
    case Planned = 'planned';
    case Operating = 'operating';
    case TemporarilyDecommissioned = 'temporarily_decommissioned';
    case Decommissioned = 'decommissioned';

    /** Only operating units count towards installed capacity */
    public function counts(): bool
    {
        return self::Operating === $this;
    }
}
