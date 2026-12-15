<?php

declare(strict_types=1);

namespace App\Orders\Domain\Model;

final readonly class CargoItem
{
    public function __construct(private CargoItemId $id, private CustomerOrder $customerOrder, private Cargo $cargo)
    {
    }

    public function id(): CargoItemId
    {
        return $this->id;
    }

    public function customerOrder(): CustomerOrder
    {
        return $this->customerOrder;
    }

    public function cargo(): Cargo
    {
        return $this->cargo;
    }
}
