<?php

declare(strict_types=1);

namespace App\Customers\Infrastructure\Orders;

use App\Customers\Domain\Repository\CustomerRepository;
use App\Orders\Application\CustomerDirectory;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\OrganizationId;
use Override;

final readonly class RepositoryCustomerDirectory implements CustomerDirectory
{
    public function __construct(
        private CustomerRepository $customers,
    ) {
    }

    #[Override]
    public function existsInOrganization(CustomerId $customerId, OrganizationId $organizationId): bool
    {
        return null !== $this->customers->byIdInOrganization($customerId, $organizationId);
    }
}
