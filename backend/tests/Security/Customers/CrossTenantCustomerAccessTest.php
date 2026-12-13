<?php

declare(strict_types=1);

namespace App\Tests\Security\Customers;

use App\Customers\Domain\Model\Customer;
use App\Customers\Domain\Model\CustomerContactId;
use App\Customers\Infrastructure\Persistence\Doctrine\DoctrineCustomerRepository;
use App\Identity\Domain\Model\Role;
use App\Identity\Infrastructure\Persistence\Doctrine\DoctrineUserRepository;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\PhoneNumber;
use App\Tests\Support\ApiTestHelpers;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class CrossTenantCustomerAccessTest extends WebTestCase
{
    use ApiTestHelpers;

    private EntityManagerInterface $entityManager;

    private DoctrineUserRepository $userRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiClient();

        $this->userRepository = new DoctrineUserRepository($this->entityManager);
    }

    /**
     * @return iterable<string, array{string, string, array<string, mixed>}>
     */
    public static function customerEndpoints(): iterable
    {
        yield 'show customer' => ['GET', '/api/customers/{customer}', []];
        yield 'update customer' => ['PUT', '/api/customers/{customer}', ['name' => 'Renamed', 'vatId' => 'PL0000000000']];
        yield 'create contact' => ['POST', '/api/customers/{customer}/contacts', [
            'name' => 'John Smith',
            'email' => 'john@example.com',
            'phone' => '+48123123123',
        ]];
        yield 'remove contact' => ['DELETE', '/api/customers/{customer}/contacts/{contact}', []];
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[DataProvider('customerEndpoints')]
    public function testForeignCustomerIsIndistinguishableFromNonexistent(string $method, string $path, array $payload): void
    {
        $organizationA = OrganizationId::generate();
        $organizationB = OrganizationId::generate();

        $this->createUser('forwarder-a@example.com', 'password', Role::FORWARDER, $organizationA);

        $contactId = CustomerContactId::generate();
        $foreignCustomer = new Customer(CustomerId::generate(), $organizationB, 'Foreign customer', null);
        $foreignCustomer->addContact($contactId, 'Foreign contact', new Email('foreign@example.com'), new PhoneNumber('+48123456789'));
        $this->customers()->save($foreignCustomer);

        // We force a read from the database instead of using the Doctrine identity map.
        $this->entityManager->clear();

        $this->login('forwarder-a@example.com', 'password');
        $token = $this->csrfToken();

        $responseBodies = [];

        foreach ([(string) $foreignCustomer->id(), (string) CustomerId::generate(), 'abc'] as $customerId) {
            $uri = strtr($path, ['{customer}' => $customerId, '{contact}' => (string) $contactId]);

            $this->client->jsonRequest($method, $uri, $payload, ['HTTP_X_CSRF_TOKEN' => $token]);

            self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

            $responseBodies[] = (string) $this->client->getResponse()->getContent();
        }

        self::assertSame($responseBodies[0], $responseBodies[1]);
        self::assertSame($responseBodies[1], $responseBodies[2]);

        $this->entityManager->clear();

        $stored = $this->customers()->byIdInOrganization($foreignCustomer->id(), $organizationB);

        self::assertNotNull($stored);
        self::assertSame('Foreign customer', $stored->name());
        self::assertNull($stored->vatId());
        self::assertCount(1, $stored->contacts());
        self::assertTrue($stored->contacts()[0]->id()->equals($contactId));
    }

    public function testListContainsOnlyCustomersFromOwnOrganization(): void
    {
        $organizationA = OrganizationId::generate();
        $organizationB = OrganizationId::generate();

        $this->createUser('user-a@example.com', 'password', organizationId: $organizationA);

        $ownCustomer = new Customer(CustomerId::generate(), $organizationA, 'Own customer', null);
        $this->customers()->save($ownCustomer);
        $this->customers()->save(new Customer(CustomerId::generate(), $organizationB, 'Foreign customer', null));
        $this->customers()->save(new Customer(CustomerId::generate(), $organizationB, 'Another foreign customer', null));

        $this->entityManager->clear();

        $this->login('user-a@example.com', 'password');

        $this->client->request('GET', '/api/customers');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $response = $this->responseJson();

        self::assertSame(1, $response['total']);
        self::assertIsArray($response['items']);
        self::assertSame(
            [(string) $ownCustomer->id()],
            array_column($response['items'], 'id'),
        );
    }

    public function testCannotRemoveContactBelongingToAnotherCustomer(): void
    {
        $organizationId = OrganizationId::generate();

        $this->createUser('forwarder@example.com', 'password', Role::FORWARDER, $organizationId);

        $contactId = CustomerContactId::generate();
        $firstCustomer = new Customer(CustomerId::generate(), $organizationId, 'First customer', null);
        $secondCustomer = new Customer(CustomerId::generate(), $organizationId, 'Second customer', null);
        $secondCustomer->addContact($contactId, 'John Smith', new Email('john@example.com'), null);
        $this->customers()->save($firstCustomer);
        $this->customers()->save($secondCustomer);

        $this->entityManager->clear();

        $this->login('forwarder@example.com', 'password');

        $this->client->jsonRequest(
            'DELETE',
            '/api/customers/'.$firstCustomer->id().'/contacts/'.$contactId,
            [],
            ['HTTP_X_CSRF_TOKEN' => $this->csrfToken()],
        );

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $this->entityManager->clear();

        $stored = $this->customers()->byIdInOrganization($secondCustomer->id(), $organizationId);

        self::assertNotNull($stored);
        self::assertCount(1, $stored->contacts());
    }

    private function customers(): DoctrineCustomerRepository
    {
        $this->disableTenantFilter();

        return new DoctrineCustomerRepository($this->entityManager);
    }
}
