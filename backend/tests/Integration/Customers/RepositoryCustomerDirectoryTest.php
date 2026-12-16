<?php

declare(strict_types=1);

namespace App\Tests\Integration\Customers;

use App\Customers\Domain\Model\Customer;
use App\Customers\Infrastructure\Orders\RepositoryCustomerDirectory;
use App\Customers\Infrastructure\Persistence\Doctrine\DoctrineCustomerRepository;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\OrganizationId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class RepositoryCustomerDirectoryTest extends KernelTestCase
{
    private DoctrineCustomerRepository $customers;

    private RepositoryCustomerDirectory $directory;

    protected function setUp(): void
    {
        self::bootKernel();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $this->customers = new DoctrineCustomerRepository($entityManager);
        $this->directory = new RepositoryCustomerDirectory($this->customers);
    }

    public function testFindsCustomerInOwnOrganization(): void
    {
        $organizationId = OrganizationId::generate();
        $customer = $this->saveCustomer($organizationId);

        self::assertTrue($this->directory->existsInOrganization($customer->id(), $organizationId));
    }

    public function testDoesNotFindCustomerFromAnotherOrganization(): void
    {
        $customer = $this->saveCustomer(OrganizationId::generate());

        self::assertFalse($this->directory->existsInOrganization($customer->id(), OrganizationId::generate()));
    }

    public function testDoesNotFindNonexistentCustomer(): void
    {
        $organizationId = OrganizationId::generate();
        $this->saveCustomer($organizationId);

        self::assertFalse($this->directory->existsInOrganization(CustomerId::generate(), $organizationId));
    }

    private function saveCustomer(OrganizationId $organizationId): Customer
    {
        $customer = new Customer(CustomerId::generate(), $organizationId, 'Polmeble Sp. z o.o.', null);

        $this->customers->save($customer);

        return $customer;
    }
}
