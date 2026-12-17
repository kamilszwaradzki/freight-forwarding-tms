<?php

declare(strict_types=1);

namespace App\Orders\UI\Http;

use App\Orders\Domain\Model\Cargo;
use App\Orders\Domain\Model\Stop;
use App\Shared\Domain\Model\TrailerType;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class CustomerOrderRequest
{
    /**
     * @param list<StopRequest>  $stops
     * @param list<CargoRequest> $cargo
     */
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $customerId,
        public TrailerType $trailerType,
        #[Assert\Count(min: 2, max: 20)]
        #[Assert\Valid]
        public array $stops,
        #[Assert\Count(min: 1, max: 50)]
        #[Assert\Valid]
        public array $cargo,
        public ?string $customerReference = null,
    ) {
    }

    /**
     * @return list<Stop>
     */
    public function stops(): array
    {
        return array_map(static fn (StopRequest $stop): Stop => $stop->toStop(), $this->stops);
    }

    /**
     * @return list<Cargo>
     */
    public function cargo(): array
    {
        return array_map(static fn (CargoRequest $cargo): Cargo => $cargo->toCargo(), $this->cargo);
    }
}
