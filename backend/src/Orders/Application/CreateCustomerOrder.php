<?php

declare(strict_types=1);

namespace App\Orders\Application;

use App\Orders\Domain\Model\Cargo;
use App\Orders\Domain\Model\Stop;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\CustomerOrderId;
use App\Shared\Domain\Model\TrailerType;

final readonly class CreateCustomerOrder
{
    /**
     * @param list<Stop>  $stops
     * @param list<Cargo> $cargos
     */
    public function __construct(
        private CustomerOrderId $id,
        private CustomerId $customerId,
        private TrailerType $trailerType,
        private array $stops,
        private array $cargos,
        private ?string $customerReference,
    ) {
    }

    public function id(): CustomerOrderId
    {
        return $this->id;
    }

    public function customerId(): CustomerId
    {
        return $this->customerId;
    }

    public function trailerType(): TrailerType
    {
        return $this->trailerType;
    }

    /** @return list<Stop> */
    public function stops(): array
    {
        return $this->stops;
    }

    /** @return list<Cargo> */
    public function cargos(): array
    {
        return $this->cargos;
    }

    public function customerReference(): ?string
    {
        return $this->customerReference;
    }
}
