<?php

declare(strict_types=1);

namespace App\Identity\Domain\Model;

enum Role: string
{
    case ADMIN = 'admin';
    case MANAGER = 'manager';
    case FORWARDER = 'forwarder';
    case ACCOUNTING = 'accounting';
    case USER = 'user';
}
