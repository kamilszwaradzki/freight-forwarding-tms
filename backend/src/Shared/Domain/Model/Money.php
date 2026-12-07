<?php

declare(strict_types=1);

namespace App\Shared\Domain\Model;

use BcMath\Number;

final readonly class Money
{
    private Number $amount;

    public function __construct(Number $amount, private Currency $currency)
    {
        $this->amount = $amount->round(2);
    }

    public function amount(): Number
    {
        return $this->amount;
    }

    public function currency(): Currency
    {
        return $this->currency;
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency()) {
            throw new CurrencyMismatch('Passed wrong currency: '.$other->currency()->value.' instead '.$this->currency->value.' currency.');
        }
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount->add($other->amount()), $this->currency);
    }

    public function sub(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount->sub($other->amount()), $this->currency);
    }

    public function compare(self $other): int
    {
        $this->assertSameCurrency($other);

        return $this->amount->compare($other->amount());
    }

    public function equals(self $other): bool
    {
        return $this->currency === $other->currency() && 0 === $this->compare($other);
    }

    public function __toString(): string
    {
        return $this->amount->__toString().' '.$this->currency->value;
    }
}
