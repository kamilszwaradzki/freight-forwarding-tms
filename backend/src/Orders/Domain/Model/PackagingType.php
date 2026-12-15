<?php

declare(strict_types=1);

namespace App\Orders\Domain\Model;

enum PackagingType: string
{
    case EurPallet = 'eur_pallet';
    case IndustrialPallet = 'industrial_pallet';
    case Box = 'box';
    case Loose = 'loose';
}
