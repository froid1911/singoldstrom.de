<?php

declare(strict_types=1);

namespace App\Enum;

enum ImportStatus: string
{
    case Running = 'running';
    case Success = 'success';
    case Failed = 'failed';
}
