<?php

declare(strict_types=1);

namespace App\Customers\Domain\Model;

use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\InvalidName;
use App\Shared\Domain\Model\PhoneNumber;

final readonly class CustomerContact
{
    private string $name;

    public function __construct(private CustomerContactId $id, private Customer $customer, string $name, private Email $email, private ?PhoneNumber $phone)
    {
        $name = $this->normalize($name);
        if ('' === $name) {
            throw new InvalidName('Customer contact name should not be empty.');
        }
        $this->name = $name;
    }

    public function id(): CustomerContactId
    {
        return $this->id;
    }

    public function customer(): Customer
    {
        return $this->customer;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function email(): Email
    {
        return $this->email;
    }

    public function phone(): ?PhoneNumber
    {
        return $this->phone;
    }

    private function normalize(string $value): string
    {
        return trim($value);
    }
}
