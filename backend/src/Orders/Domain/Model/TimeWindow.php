<?php

declare(strict_types=1);

namespace App\Orders\Domain\Model;

use DateTimeImmutable;
use DateTimeZone;

final readonly class TimeWindow
{
    private DateTimeImmutable $from;
    private DateTimeImmutable $to;

    public function __construct(DateTimeImmutable $from, DateTimeImmutable $to)
    {
        if ($from >= $to) {
            throw new InvalidTimeWindow('From date cannot later than To date.');
        }
        $this->from = $from->setTimezone(new DateTimeZone('UTC'));
        $this->to = $to->setTimezone(new DateTimeZone('UTC'));
    }

    public function from(): DateTimeImmutable
    {
        return $this->from;
    }

    public function to(): DateTimeImmutable
    {
        return $this->to;
    }
}
