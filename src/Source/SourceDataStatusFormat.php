<?php

declare(strict_types=1);

namespace App\Source;

enum SourceDataStatusFormat: string
{
    case Date = 'date';
    case DateTime = 'datetime';
}
