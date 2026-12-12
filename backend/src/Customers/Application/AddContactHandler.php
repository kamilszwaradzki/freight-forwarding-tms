<?php

declare(strict_types=1);

namespace App\Customers\Application;

use App\Customers\Domain\Repository\CustomerRepository;
use App\Shared\Application\Tenant\CurrentTenant;

final readonly class AddContactHandler
{
    public function __construct(
        private CustomerRepository $customers,
        private CurrentTenant $currentTenant,
    ) {
    }

    public function __invoke(AddContact $command): void
    {
        $customer = $this->customers->byIdInOrganization(
            $command->customerId(),
            $this->currentTenant->organizationId(),
        );

        if (null === $customer) {
            throw new CustomerNotFound();
        }

        $customer->addContact($command->id(), $command->name(), $command->email(), $command->phone());

        $this->customers->save($customer);
    }
}
