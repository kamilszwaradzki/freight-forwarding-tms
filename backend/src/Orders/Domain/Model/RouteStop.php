<?php

declare(strict_types=1);

namespace App\Orders\Domain\Model;

final readonly class RouteStop
{
    public function __construct(private RouteStopId $id, private CustomerOrder $customerOrder, private int $position, private Stop $stop)
    {
    }

    public function id(): RouteStopId
    {
        return $this->id;
    }

    public function customerOrder(): CustomerOrder
    {
        return $this->customerOrder;
    }

    public function position(): int
    {
        return $this->position;
    }

    public function stop(): Stop
    {
        return $this->stop;
    }
}
