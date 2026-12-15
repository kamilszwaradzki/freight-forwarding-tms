<?php

declare(strict_types=1);

namespace App\Shared\Domain\Model;

enum TrailerType: string
{
    case Tilt = 'tilt';
    case Reefer = 'reefer';
    case Box = 'box';
    case Mega = 'mega';
}
