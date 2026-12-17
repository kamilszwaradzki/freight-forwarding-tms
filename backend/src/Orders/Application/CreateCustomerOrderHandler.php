<?php

declare(strict_types=1);

namespace App\Orders\Application;

use App\Orders\Domain\Model\CustomerOrder;
use App\Orders\Domain\Repository\CustomerOrderRepository;
use App\Shared\Application\Tenant\CurrentTenant;

final readonly class CreateCustomerOrderHandler
{
    public function __construct(
        private CustomerDirectory $customers,
        private CustomerOrderRepository $orders,
        private CurrentTenant $currentTenant,
    ) {
    }

    public function __invoke(CreateCustomerOrder $command): void
    {
        $organizationId = $this->currentTenant->organizationId();

        if (!$this->customers->existsInOrganization($command->customerId(), $organizationId)) {
            throw new UnknownCustomer();
        }

        $customerOrder = new CustomerOrder(
            $command->id(),
            $organizationId,
            $command->customerId(),
            $command->trailerType(),
            $command->stops(),
            $command->cargos(),
            $command->customerReference(),
        );

        $this->orders->save($customerOrder);
    }
}
