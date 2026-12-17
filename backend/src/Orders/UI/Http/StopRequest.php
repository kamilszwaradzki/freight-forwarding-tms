<?php

declare(strict_types=1);

namespace App\Orders\UI\Http;

use App\Orders\Domain\Model\Address;
use App\Orders\Domain\Model\Stop;
use App\Orders\Domain\Model\StopType;
use App\Orders\Domain\Model\TimeWindow;
use DateTimeImmutable;
use LogicException;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class StopRequest
{
    public function __construct(
        public StopType $type,
        #[Assert\NotBlank(normalizer: 'trim')]
        public string $postalCode,
        #[Assert\NotBlank(normalizer: 'trim')]
        public string $city,
        #[Assert\NotBlank(normalizer: 'trim')]
        public string $countryCode,
        #[Assert\NotBlank]
        #[Assert\DateTime(format: \DATE_ATOM)]
        public string $from,
        #[Assert\NotBlank]
        #[Assert\DateTime(format: \DATE_ATOM)]
        public string $to,
        public ?string $street = null,
    ) {
    }

    public function toStop(): Stop
    {
        return new Stop(
            $this->type,
            new Address($this->street, $this->postalCode, $this->city, $this->countryCode),
            new TimeWindow(self::dateTime($this->from), self::dateTime($this->to)),
        );
    }

    private static function dateTime(string $value): DateTimeImmutable
    {
        $dateTime = DateTimeImmutable::createFromFormat(\DATE_ATOM, $value);

        if (false === $dateTime) {
            throw new LogicException('Date must be validated before building a stop.');
        }

        return $dateTime;
    }
}
