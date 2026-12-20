<?php

declare(strict_types=1);

namespace App\Source;

enum SourceScope: string
{
    case Global = 'global';
    case Place = 'place';
    case Regional = 'regional';
}
