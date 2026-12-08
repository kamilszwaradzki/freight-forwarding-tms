<?php

declare(strict_types=1);

namespace App\Identity\Domain\Model;

enum Role: string
{
    case USER = 'user';
    case ADMIN = 'admin';
}
