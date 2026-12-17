<?php

declare(strict_types=1);

namespace App\Orders\UI\Http;

use App\Orders\Domain\Model\Cargo;
use App\Orders\Domain\Model\PackagingType;

final readonly class CargoRequest
{
    public function __construct(
        public PackagingType $packagingType,
        public int $quantity,
        public int $weightKg,
        public ?string $description = null,
    ) {
    }

    public function toCargo(): Cargo
    {
        return new Cargo($this->packagingType, $this->quantity, $this->weightKg, $this->description);
    }
}
