<?php

declare(strict_types=1);

namespace App\Shared\Application\Tenant;

use App\Shared\Domain\Model\OrganizationId;

interface CurrentTenant
{
    public function organizationId(): OrganizationId;
}
