<?php

declare(strict_types=1);

namespace App\Enums;

enum TunnelStatus: string
{
    case Running = 'running';
    case Stopped = 'stopped';
    case Error = 'error';
}
