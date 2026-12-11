<?php

declare(strict_types=1);

namespace App\Customers\Application;

use App\Customers\Domain\Repository\CustomerRepository;
use App\Shared\Application\Tenant\CurrentTenant;

final readonly class UpdateCustomerHandler
{
    public function __construct(
        private CustomerRepository $customers,
        private CurrentTenant $currentTenant,
    ) {
    }

    public function __invoke(UpdateCustomer $command): void
    {
        $customer = $this->customers->byIdInOrganization(
            $command->id(),
            $this->currentTenant->organizationId(),
        );

        if (null === $customer) {
            throw new CustomerNotFound();
        }

        $customer->rename($command->name());
        $customer->changeVatId($command->vatId());

        $this->customers->save($customer);
    }
}
