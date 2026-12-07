<?php

declare(strict_types=1);

namespace App\Shared\Domain\Model;

enum Currency: string
{
    case EUR = 'EUR';
    case PLN = 'PLN';
}
