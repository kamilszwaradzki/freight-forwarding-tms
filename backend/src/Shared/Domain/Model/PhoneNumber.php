<?php

declare(strict_types=1);

namespace App\Shared\Domain\Model;

final readonly class PhoneNumber
{
    /** @var non-empty-string */
    private string $phoneNumber;

    public function __construct(string $phoneNumber)
    {
        $phoneNumber = $this->normalize($phoneNumber);
        if ('' === $phoneNumber || mb_strlen($phoneNumber) > 32 || false === filter_var($phoneNumber, \FILTER_VALIDATE_REGEXP,
            ['options' => ['regexp' => "/^\+?(?=(?:[^\d]*\d){7,15}[^\d]*$)[\d\s().-]+$/"]])) {
            throw new InvalidPhoneNumber('Invalid phone number.');
        }
        $this->phoneNumber = $phoneNumber;
    }

    /** @return non-empty-string */
    public function value(): string
    {
        return $this->phoneNumber;
    }

    public function equals(self $otherPhoneNumber): bool
    {
        return $this->value() === $otherPhoneNumber->value();
    }

    private function normalize(string $value): string
    {
        return trim($value);
    }
}
