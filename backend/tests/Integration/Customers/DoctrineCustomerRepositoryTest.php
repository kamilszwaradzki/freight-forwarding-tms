<?php

declare(strict_types=1);

namespace App\Tests\Integration\Customers;

use App\Customers\Domain\Model\Customer;
use App\Customers\Domain\Model\CustomerContactId;
use App\Customers\Infrastructure\Persistence\Doctrine\DoctrineCustomerRepository;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\PhoneNumber;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DoctrineCustomerRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);
    }

    public function testSavesAndFindsCustomerByIdWithinOrganizationWithoutVat(): void
    {
        $customers = new DoctrineCustomerRepository($this->entityManager);

        $organizationId = OrganizationId::generate();
        $name = 'example-customer';

        $customer = new Customer(
            CustomerId::generate(),
            $organizationId,
            $name,
            null,
        );

        $customers->save($customer);
        $this->entityManager->clear();

        $found = $customers->byIdInOrganization(
            $customer->id(),
            $organizationId,
        );

        self::assertNotNull($found);
        self::assertTrue($found->id()->equals($customer->id()));
        self::assertSame($name, $found->name());
        self::assertNull($found->vatId());
    }

    public function testPersistsCustomerContactsWithAndWithoutPhoneNumber(): void
    {
        $customers = new DoctrineCustomerRepository($this->entityManager);

        $organizationId = OrganizationId::generate();
        $customer = new Customer(
            CustomerId::generate(),
            $organizationId,
            'example-customer',
            null,
        );

        $customer->addContact(
            CustomerContactId::generate(),
            'first',
            new Email('first@example.com'),
            new PhoneNumber('+48900800700'),
        );

        $customer->addContact(
            CustomerContactId::generate(),
            'second',
            new Email('second@example.com'),
            null,
        );

        $customers->save($customer);
        $this->entityManager->clear();

        $found = $customers->byIdInOrganization(
            $customer->id(),
            $organizationId,
        );

        self::assertNotNull($found);
        self::assertCount(2, $found->contacts());

        self::assertSame(
            '+48900800700',
            $found->contacts()[0]->phone()?->value(),
        );
        self::assertNull($found->contacts()[1]->phone()?->value());
    }

    public function testRemovesContactUsingOrphanRemoval(): void
    {
        $customers = new DoctrineCustomerRepository($this->entityManager);

        $organizationId = OrganizationId::generate();
        $customer = new Customer(
            CustomerId::generate(),
            $organizationId,
            'example-customer',
            null,
        );

        $contactToRemove = CustomerContactId::generate();

        $customer->addContact(
            CustomerContactId::generate(),
            'first',
            new Email('first@example.com'),
            null,
        );

        $customer->addContact(
            $contactToRemove,
            'second',
            new Email('second@example.com'),
            null,
        );

        $customers->save($customer);
        $this->entityManager->clear();

        $found = $customers->byIdInOrganization(
            $customer->id(),
            $organizationId,
        );

        self::assertNotNull($found);

        $found->removeContact($contactToRemove);
        $customers->save($found);
        $this->entityManager->clear();

        $foundAfterRemoval = $customers->byIdInOrganization(
            $customer->id(),
            $organizationId,
        );

        self::assertNotNull($foundAfterRemoval);
        self::assertCount(1, $foundAfterRemoval->contacts());
        self::assertSame('first', $foundAfterRemoval->contacts()[0]->name());
    }

    public function testDoesNotFindCustomerFromAnotherOrganization(): void
    {
        $customers = new DoctrineCustomerRepository($this->entityManager);

        $customerOrganizationId = OrganizationId::generate();
        $otherOrganizationId = OrganizationId::generate();

        $customer = new Customer(
            CustomerId::generate(),
            $customerOrganizationId,
            'example-customer',
            null,
        );

        $customers->save($customer);
        $this->entityManager->clear();

        self::assertNull(
            $customers->byIdInOrganization(
                $customer->id(),
                $otherOrganizationId,
            ),
        );
    }

    public function testListsCustomersInOrganizationUsingPagination(): void
    {
        $customers = new DoctrineCustomerRepository($this->entityManager);

        $organizationA = OrganizationId::generate();
        $organizationB = OrganizationId::generate();

        $alpha = new Customer(
            CustomerId::generate(),
            $organizationA,
            'Alpha',
            null,
        );

        $bravo = new Customer(
            CustomerId::generate(),
            $organizationA,
            'Bravo',
            null,
        );

        $charlie = new Customer(
            CustomerId::generate(),
            $organizationA,
            'Charlie',
            null,
        );

        $foreign = new Customer(
            CustomerId::generate(),
            $organizationB,
            'Foreign',
            null,
        );

        $customers->save($alpha);
        $customers->save($bravo);
        $customers->save($charlie);
        $customers->save($foreign);

        $this->entityManager->clear();

        $firstPage = $customers->listForOrganization($organizationA, 1, 2);
        $secondPage = $customers->listForOrganization($organizationA, 2, 2);

        self::assertCount(2, $firstPage);
        self::assertCount(1, $secondPage);

        self::assertSame(
            ['Alpha', 'Bravo'],
            array_map(
                static fn (Customer $customer): string => $customer->name(),
                $firstPage,
            ),
        );

        self::assertSame(
            ['Charlie'],
            array_map(
                static fn (Customer $customer): string => $customer->name(),
                $secondPage,
            ),
        );

        $listedIds = array_map(
            static fn (Customer $customer): string => (string) $customer->id(),
            [...$firstPage, ...$secondPage],
        );

        self::assertNotContains((string) $foreign->id(), $listedIds);
        self::assertSame(3, $customers->countForOrganization($organizationA));
    }
}
