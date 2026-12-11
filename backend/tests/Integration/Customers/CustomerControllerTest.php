<?php

declare(strict_types=1);

namespace App\Tests\Integration\Customers;

use App\Customers\Domain\Model\Customer;
use App\Identity\Domain\Model\Role;
use App\Identity\Domain\Model\User;
use App\Identity\Infrastructure\Persistence\Doctrine\DoctrineUserRepository;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\UserId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

final class CustomerControllerTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private PasswordHasherInterface $hasher;
    private KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();

        static::getContainer()
            ->get('cache.rate_limiter')
            ->clear();

        $this->entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $this->hasher = static::getContainer()
            ->get(PasswordHasherFactoryInterface::class)
            ->getPasswordHasher(PasswordAuthenticatedUserInterface::class);
    }

    public function testCreatesCustomerAndRetrievesIt(): void
    {
        $password = 'correct-password';
        $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $this->login('forwarder@example.com', $password);

        $this->client->jsonRequest('POST', '/api/customers', [
            'name' => 'Acme Corporation',
            'vatId' => '1234567890',
        ]);

        self::assertResponseStatusCodeSame(201);

        $response = json_decode(
            (string) $this->client->getResponse()->getContent(),
            true,
        );

        self::assertIsArray($response);
        self::assertArrayHasKey('id', $response);

        $location = $this->client->getResponse()
            ->headers
            ->get('Location');

        self::assertNotNull($location);
        self::assertSame(
            '/api/customers/'.$response['id'],
            $location,
        );

        $this->client->jsonRequest('GET', $location);

        self::assertResponseIsSuccessful();

        $customerResponse = json_decode(
            (string) $this->client->getResponse()->getContent(),
            true,
        );

        self::assertSame([
            'id' => $response['id'],
            'name' => 'Acme Corporation',
            'vatId' => '1234567890',
            'contacts' => [],
        ], $customerResponse);
    }

    public function testRejectsCustomerWithBlankName(): void
    {
        $password = 'correct-password';
        $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $this->login('forwarder@example.com', $password);

        $this->client->jsonRequest('POST', '/api/customers', [
            'name' => '   ',
            'vatId' => null,
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testRejectsCustomerCreationForRegularUser(): void
    {
        $password = 'correct-password';
        $this->createUser(
            'user@example.com',
            $password,
            Role::USER,
        );

        $this->login('user@example.com', $password);

        $this->client->jsonRequest('POST', '/api/customers', [
            'name' => 'Acme Corporation',
            'vatId' => null,
        ]);

        self::assertResponseStatusCodeSame(403);
    }

    public function testRejectsCustomerCreationWithoutAuthentication(): void
    {
        $this->client->jsonRequest('POST', '/api/customers', [
            'name' => 'Acme Corporation',
            'vatId' => null,
        ]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testReturnsNotFoundForInvalidCustomerId(): void
    {
        $password = 'correct-password';
        $this->createUser(
            'user@example.com',
            $password,
            Role::USER,
        );

        $this->login('user@example.com', $password);

        $this->client->jsonRequest(
            'GET',
            '/api/customers/invalid-id',
        );

        self::assertResponseStatusCodeSame(404);

        self::assertJsonStringEqualsJsonString(
            '{"error":"Not found."}',
            (string) $this->client->getResponse()->getContent(),
        );
    }

    public function testRegularUserCanShowCustomer(): void
    {
        $user = $this->createUser(
            'user@example.com',
            'password',
            Role::USER,
        );

        $customer = new Customer(
            CustomerId::generate(),
            $user->organizationId(),
            'Test customer',
            null,
        );

        $this->entityManager->persist($customer);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->login('user@example.com', 'password');

        $this->client->request('GET', '/api/customers/'.$customer->id());

        self::assertResponseStatusCodeSame(200);

        self::assertJsonStringEqualsJsonString(
            json_encode([
                'id' => (string) $customer->id(),
                'name' => 'Test customer',
                'vatId' => null,
                'contacts' => [],
            ], \JSON_THROW_ON_ERROR),
            (string) $this->client->getResponse()->getContent(),
        );
    }

    public function testUpdatesCustomer(): void
    {
        $password = 'correct-password';
        $user = $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $customer = $this->persistCustomer(
            $user->organizationId(),
            'Old name',
            '1234567890',
        );

        $this->login('forwarder@example.com', $password);

        $this->client->jsonRequest(
            'PUT',
            '/api/customers/'.$customer->id(),
            [
                'name' => 'Updated name',
                'vatId' => null,
            ],
        );

        self::assertResponseStatusCodeSame(204);

        $this->client->jsonRequest(
            'GET',
            '/api/customers/'.$customer->id(),
        );

        self::assertResponseStatusCodeSame(200);

        self::assertJsonStringEqualsJsonString(
            json_encode([
                'id' => (string) $customer->id(),
                'name' => 'Updated name',
                'vatId' => null,
                'contacts' => [],
            ], \JSON_THROW_ON_ERROR),
            (string) $this->client->getResponse()->getContent(),
        );
    }

    public function testRejectsCustomerUpdateWithBlankName(): void
    {
        $password = 'correct-password';
        $user = $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $customer = $this->persistCustomer(
            $user->organizationId(),
            'Existing name',
            null,
        );

        $this->login('forwarder@example.com', $password);

        $this->client->jsonRequest(
            'PUT',
            '/api/customers/'.$customer->id(),
            [
                'name' => ' ',
                'vatId' => null,
            ],
        );

        self::assertResponseStatusCodeSame(422);
    }

    public function testReturnsNotFoundWhenUpdatingNonexistentCustomer(): void
    {
        $password = 'correct-password';
        $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $this->login('forwarder@example.com', $password);

        $customerId = CustomerId::generate();

        $this->client->jsonRequest(
            'PUT',
            '/api/customers/'.$customerId,
            [
                'name' => 'Updated name',
                'vatId' => null,
            ],
        );

        self::assertResponseStatusCodeSame(404);

        self::assertJsonStringEqualsJsonString(
            '{"error":"Not found."}',
            (string) $this->client->getResponse()->getContent(),
        );
    }

    public function testRejectsCustomerUpdateForRegularUser(): void
    {
        $password = 'correct-password';
        $user = $this->createUser(
            'user@example.com',
            $password,
            Role::USER,
        );

        $customer = $this->persistCustomer(
            $user->organizationId(),
            'Existing name',
            null,
        );

        $this->login('user@example.com', $password);

        $this->client->jsonRequest(
            'PUT',
            '/api/customers/'.$customer->id(),
            [
                'name' => 'Updated name',
                'vatId' => null,
            ],
        );

        self::assertResponseStatusCodeSame(403);
    }

    public function testListsCustomersWithPagination(): void
    {
        $password = 'correct-password';
        $user = $this->createUser(
            'user@example.com',
            $password,
            Role::USER,
        );

        $organizationId = $user->organizationId();

        $this->persistCustomer($organizationId, 'Alpha', null);
        $this->persistCustomer($organizationId, 'Bravo', null);
        $charlie = $this->persistCustomer($organizationId, 'Charlie', null);

        $this->login('user@example.com', $password);

        $this->client->request(
            'GET',
            '/api/customers?page=2&limit=2',
        );

        self::assertResponseStatusCodeSame(200);

        $response = json_decode(
            (string) $this->client->getResponse()->getContent(),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );

        self::assertSame(2, $response['page']);
        self::assertSame(2, $response['limit']);
        self::assertSame(3, $response['total']);
        self::assertCount(1, $response['items']);

        self::assertSame([
            'id' => (string) $charlie->id(),
            'name' => 'Charlie',
            'vatId' => null,
        ], $response['items'][0]);
    }

    public function testListsCustomersWithDefaultPagination(): void
    {
        $password = 'correct-password';
        $this->createUser(
            'user@example.com',
            $password,
            Role::USER,
        );

        $this->login('user@example.com', $password);

        $this->client->request('GET', '/api/customers');

        self::assertResponseStatusCodeSame(200);

        $response = json_decode(
            (string) $this->client->getResponse()->getContent(),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );

        self::assertSame(1, $response['page']);
        self::assertSame(20, $response['limit']);
        self::assertSame(0, $response['total']);
        self::assertSame([], $response['items']);
    }

    public function testRejectsCustomerListWithLimitAboveMaximum(): void
    {
        $password = 'correct-password';
        $this->createUser(
            'user@example.com',
            $password,
            Role::USER,
        );

        $this->login('user@example.com', $password);

        $this->client->request('GET', '/api/customers?limit=101');

        self::assertResponseStatusCodeSame(422);
    }

    public function testRejectsCustomerListWithNonPositivePage(): void
    {
        $password = 'correct-password';
        $this->createUser(
            'user@example.com',
            $password,
            Role::USER,
        );

        $this->login('user@example.com', $password);

        $this->client->request('GET', '/api/customers?page=0');

        self::assertResponseStatusCodeSame(422);
    }

    public function testNormalizesBlankVatIdToNullWhenUpdatingCustomer(): void
    {
        $user = $this->createUser(
            'forwarder@example.com',
            'password',
            Role::FORWARDER,
        );

        $customer = $this->persistCustomer(
            $user->organizationId(),
            'Test Customer',
            '1234567890',
        );

        $this->login('forwarder@example.com', 'password');

        $this->client->request(
            'PUT',
            '/api/customers/'.$customer->id(),
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'name' => 'Updated Customer',
                'vatId' => ' ',
            ], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(204);

        $this->client->request('GET', '/api/customers/'.$customer->id());

        self::assertResponseIsSuccessful();
        self::assertJsonStringEqualsJsonString(
            json_encode([
                'contacts' => [],
                'id' => (string) $customer->id(),
                'name' => 'Updated Customer',
                'vatId' => null,
            ], \JSON_THROW_ON_ERROR),
            (string) $this->client->getResponse()->getContent(),
        );
    }

    private function login(string $email, string $password): void
    {
        $this->client->jsonRequest('POST', '/api/login', [
            'email' => $email,
            'password' => $password,
        ]);

        self::assertResponseStatusCodeSame(200);
    }

    private function createUser(
        string $email,
        string $password,
        Role $role,
    ): User {
        $hash = $this->hasher->hash($password);

        $users = new DoctrineUserRepository($this->entityManager);

        $user = new User(
            UserId::generate(),
            OrganizationId::generate(),
            new Email($email),
            $hash,
            $role,
        );

        $users->save($user);

        $this->entityManager->clear();

        return $user;
    }

    private function persistCustomer(
        OrganizationId $organizationId,
        string $name,
        ?string $vatId,
    ): Customer {
        $customer = new Customer(
            CustomerId::generate(),
            $organizationId,
            $name,
            $vatId,
        );

        $this->entityManager->persist($customer);
        $this->entityManager->flush();
        $this->entityManager->clear();

        return $customer;
    }
}
