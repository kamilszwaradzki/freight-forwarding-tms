<?php

declare(strict_types=1);

namespace App\Customers\Domain\Repository;

use App\Customers\Domain\Model\Customer;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\OrganizationId;

interface CustomerRepository
{
    public function save(Customer $customer): void;

    public function byIdInOrganization(CustomerId $id, OrganizationId $organizationId): ?Customer;

    /** @return list<Customer> */
    public function listForOrganization(OrganizationId $organizationId, int $page, int $limit): array;

    public function countForOrganization(OrganizationId $organizationId): int;
}
