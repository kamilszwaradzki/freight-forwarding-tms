<?php

declare(strict_types=1);

namespace App\Customers\Application;

use App\Customers\Domain\Repository\CustomerRepository;
use App\Shared\Application\Tenant\CurrentTenant;

final readonly class RemoveContactHandler
{
    public function __construct(
        private CustomerRepository $customers,
        private CurrentTenant $currentTenant,
    ) {
    }

    public function __invoke(RemoveContact $command): void
    {
        $customer = $this->customers->byIdInOrganization(
            $command->customerId(),
            $this->currentTenant->organizationId(),
        );

        if (null === $customer) {
            throw new CustomerNotFound();
        }

        $customer->removeContact($command->contactId());

        $this->customers->save($customer);
    }
}
