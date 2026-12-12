<?php

declare(strict_types=1);

namespace App\Customers\Application;

use App\Customers\Domain\Model\CustomerContactId;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\PhoneNumber;

final readonly class AddContact
{
    public function __construct(
        private CustomerContactId $id,
        private CustomerId $customerId,
        private string $name,
        private Email $email,
        private ?PhoneNumber $phone,
    ) {
    }

    public function id(): CustomerContactId
    {
        return $this->id;
    }

    public function customerId(): CustomerId
    {
        return $this->customerId;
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
}
