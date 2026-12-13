<?php

declare(strict_types=1);

namespace App\Tests\Security\Customers;

use App\Customers\Domain\Model\Customer;
use App\Customers\Domain\Model\CustomerContactId;
use App\Customers\Infrastructure\Persistence\Doctrine\DoctrineCustomerRepository;
use App\Identity\Domain\Model\Role;
use App\Identity\Infrastructure\Persistence\Doctrine\DoctrineUserRepository;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\OrganizationId;
use App\Tests\Support\ApiTestHelpers;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class CustomerMassAssignmentTest extends WebTestCase
{
    use ApiTestHelpers;

    private EntityManagerInterface $entityManager;

    private DoctrineUserRepository $userRepository;

    private OrganizationId $organizationA;

    private OrganizationId $organizationB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiClient();

        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $this->userRepository = new DoctrineUserRepository($this->entityManager);

        $this->organizationA = OrganizationId::generate();
        $this->organizationB = OrganizationId::generate();

        $this->createUser('forwarder-a@example.com', 'password', Role::FORWARDER, $this->organizationA);
    }

    public function testCreateIgnoresClientSuppliedIdAndOrganization(): void
    {
        $suppliedId = (string) CustomerId::generate();

        $this->login('forwarder-a@example.com', 'password');

        $this->client->jsonRequest(
            'POST',
            '/api/customers',
            [
                'id' => $suppliedId,
                'organizationId' => (string) $this->organizationB,
                'name' => 'Acme',
            ],
            ['HTTP_X_CSRF_TOKEN' => $this->csrfToken()],
        );

        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $createdId = $this->responseJson()['id'];

        self::assertIsString($createdId);
        self::assertNotSame($suppliedId, $createdId);

        $this->entityManager->clear();

        $customerId = CustomerId::fromString($createdId);

        $stored = $this->customers()->byIdInOrganization($customerId, $this->organizationA);

        self::assertNotNull($stored);
        self::assertTrue($stored->organizationId()->equals($this->organizationA));
        self::assertNull($this->customers()->byIdInOrganization(CustomerId::fromString($suppliedId), $this->organizationB));
    }

    public function testUpdateIgnoresClientSuppliedOrganization(): void
    {
        $customer = new Customer(CustomerId::generate(), $this->organizationA, 'Acme', null);
        $this->customers()->save($customer);
        $this->entityManager->clear();

        $this->login('forwarder-a@example.com', 'password');

        $this->client->jsonRequest(
            'PUT',
            '/api/customers/'.$customer->id(),
            [
                'id' => (string) CustomerId::generate(),
                'organizationId' => (string) $this->organizationB,
                'name' => 'Acme Renamed',
            ],
            ['HTTP_X_CSRF_TOKEN' => $this->csrfToken()],
        );

        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $this->entityManager->clear();

        $stored = $this->customers()->byIdInOrganization($customer->id(), $this->organizationA);

        self::assertNotNull($stored);
        self::assertSame('Acme Renamed', $stored->name());
        self::assertTrue($stored->organizationId()->equals($this->organizationA));
    }

    public function testAddContactIgnoresClientSuppliedId(): void
    {
        $customer = new Customer(CustomerId::generate(), $this->organizationA, 'Acme', null);
        $this->customers()->save($customer);
        $this->entityManager->clear();

        $suppliedId = (string) CustomerContactId::generate();

        $this->login('forwarder-a@example.com', 'password');

        $this->client->jsonRequest(
            'POST',
            '/api/customers/'.$customer->id().'/contacts',
            [
                'id' => $suppliedId,
                'name' => 'John Smith',
                'email' => 'john@example.com',
                'phone' => null,
            ],
            ['HTTP_X_CSRF_TOKEN' => $this->csrfToken()],
        );

        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $createdId = $this->responseJson()['id'];

        self::assertNotSame($suppliedId, $createdId);

        $this->entityManager->clear();

        $stored = $this->customers()->byIdInOrganization($customer->id(), $this->organizationA);

        self::assertNotNull($stored);
        self::assertCount(1, $stored->contacts());
        self::assertSame($createdId, (string) $stored->contacts()[0]->id());
    }

    private function customers(): DoctrineCustomerRepository
    {
        $this->disableTenantFilter();

        return new DoctrineCustomerRepository($this->entityManager);
    }
}
