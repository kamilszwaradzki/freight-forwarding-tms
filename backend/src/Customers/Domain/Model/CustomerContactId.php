<?php

declare(strict_types=1);

namespace App\Customers\Domain\Model;

use App\Shared\Domain\Model\InvalidId;
use Symfony\Component\Uid\Uuid;

final readonly class CustomerContactId
{
    private function __construct(private Uuid $id)
    {
    }

    public function value(): Uuid
    {
        return $this->id;
    }

    public static function generate(): self
    {
        return new self(Uuid::v7());
    }

    public static function fromString(string $value): self
    {
        if (!Uuid::isValid($value)) {
            throw new InvalidId('Invalid customer contact identifier');
        }

        return new self(Uuid::fromString($value));
    }

    public function equals(self $otherCustId): bool
    {
        return $this->value()->equals($otherCustId->value());
    }

    public function __toString(): string
    {
        return $this->id->toRfc4122();
    }
}
