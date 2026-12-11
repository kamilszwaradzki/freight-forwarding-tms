<?php

declare(strict_types=1);

namespace App\Customers\Application;

use App\Shared\Domain\Model\CustomerId;

final readonly class UpdateCustomer
{
    public function __construct(
        private CustomerId $id,
        private string $name,
        private ?string $vatId,
    ) {
    }

    public function id(): CustomerId
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function vatId(): ?string
    {
        return $this->vatId;
    }
}
