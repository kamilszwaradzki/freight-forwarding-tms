<?php

declare(strict_types=1);

namespace App\Orders\Domain\Model;

enum StopType: string
{
    case Loading = 'loading';
    case Unloading = 'unloading';
}
