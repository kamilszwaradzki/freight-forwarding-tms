<?php

declare(strict_types=1);

namespace App\Orders\Domain\Model;

final readonly class Cargo
{
    private int $quantity;
    private int $weightKg;
    private ?string $description;

    public function __construct(private PackagingType $packagingType, int $quantity, int $weightKg, ?string $description)
    {
        $description = $this->normalize($description ?? '');
        if (mb_strlen($description) > 255) {
            throw new InvalidCargo('Cargo description must have maximum 255 characters.');
        }
        $this->description = ('' === $description) ? null : $description;

        if ($quantity <= 0) {
            throw new InvalidCargo('Cargo quantity must be greater than 0.');
        }
        $this->quantity = $quantity;

        if ($weightKg <= 0) {
            throw new InvalidCargo('Cargo weight must be greater than 0.');
        }
        $this->weightKg = $weightKg;
    }

    public function packagingType(): PackagingType
    {
        return $this->packagingType;
    }

    public function quantity(): int
    {
        return $this->quantity;
    }

    public function weightKg(): int
    {
        return $this->weightKg;
    }

    public function description(): ?string
    {
        return $this->description;
    }

    private function normalize(string $value): string
    {
        return trim($value);
    }
}
