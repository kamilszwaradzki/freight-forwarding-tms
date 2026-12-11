<?php

declare(strict_types=1);

namespace App\Customers\Application;

use App\Customers\Domain\Model\Customer;
use App\Customers\Domain\Repository\CustomerRepository;
use App\Shared\Application\Tenant\CurrentTenant;

final readonly class CreateCustomerHandler
{
    public function __construct(
        private CustomerRepository $customers,
        private CurrentTenant $currentTenant,
    ) {
    }

    public function __invoke(CreateCustomer $command): void
    {
        $customer = new Customer(
            $command->id(),
            $this->currentTenant->organizationId(),
            $command->name(),
            $command->vatId(),
        );

        $this->customers->save($customer);
    }
}
