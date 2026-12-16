<?php

declare(strict_types=1);

namespace App\Orders\Application;

use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\OrganizationId;

interface CustomerDirectory
{
    public function existsInOrganization(CustomerId $customerId, OrganizationId $organizationId): bool;
}
