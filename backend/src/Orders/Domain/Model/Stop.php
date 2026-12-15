<?php

declare(strict_types=1);

namespace App\Orders\Domain\Model;

final readonly class Stop
{
    public function __construct(private StopType $stopType, private Address $address, private TimeWindow $timeWindow)
    {
    }

    public function stopType(): StopType
    {
        return $this->stopType;
    }

    public function address(): Address
    {
        return $this->address;
    }

    public function timeWindow(): TimeWindow
    {
        return $this->timeWindow;
    }
}
