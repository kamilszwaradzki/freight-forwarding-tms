<?php

declare(strict_types=1);

namespace App\Customers\Application;

use App\Customers\Domain\Model\CustomerContactId;
use App\Shared\Domain\Model\CustomerId;

final readonly class RemoveContact
{
    public function __construct(
        private CustomerId $customerId,
        private CustomerContactId $contactId,
    ) {
    }

    public function customerId(): CustomerId
    {
        return $this->customerId;
    }

    public function contactId(): CustomerContactId
    {
        return $this->contactId;
    }
}
