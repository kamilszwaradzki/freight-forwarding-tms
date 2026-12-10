<?php

declare(strict_types=1);

namespace App\Tests\Unit\Customers\Domain\Model;

use App\Customers\Domain\Model\ContactNotFound;
use App\Customers\Domain\Model\Customer;
use App\Customers\Domain\Model\CustomerContactId;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\InvalidName;
use App\Shared\Domain\Model\OrganizationId;
use PHPUnit\Framework\TestCase;

final class CustomerTest extends TestCase
{
    public function testCustomerNameIsEmpty(): void
    {
        $this->expectException(InvalidName::class);

        new Customer(CustomerId::generate(), OrganizationId::generate(), '  ', 'PL723666111');
    }

    public function testRemovesContact(): void
    {
        $customer = new Customer(CustomerId::generate(), OrganizationId::generate(), 'Aspex', 'PL723666111');
        $contactId = CustomerContactId::generate();
        $customer->addContact($contactId, 'Jan', new Email('jan@example.com'), null);

        $customer->removeContact(CustomerContactId::fromString((string) $contactId));

        self::assertCount(0, $customer->contacts());
    }

    public function testRemovingUnknownContactThrows(): void
    {
        $customer = new Customer(CustomerId::generate(), OrganizationId::generate(), 'Aspex', null);

        $this->expectException(ContactNotFound::class);

        $customer->removeContact(CustomerContactId::generate());
    }
}
