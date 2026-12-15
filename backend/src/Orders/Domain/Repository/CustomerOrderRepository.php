<?php

declare(strict_types=1);

namespace App\Orders\Domain\Repository;

use App\Orders\Domain\Model\CustomerOrder;
use App\Shared\Domain\Model\CustomerOrderId;
use App\Shared\Domain\Model\OrganizationId;

interface CustomerOrderRepository
{
    public function save(CustomerOrder $order): void;

    public function byIdInOrganization(CustomerOrderId $id, OrganizationId $organizationId): ?CustomerOrder;
}
