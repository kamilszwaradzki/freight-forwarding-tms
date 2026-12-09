<?php

declare(strict_types=1);

namespace App\Shared\Application\Tenant;

use LogicException;

final class NoTenantInContext extends LogicException
{
    public function __construct()
    {
        parent::__construct('No tenant available in the current security context.');
    }
}
