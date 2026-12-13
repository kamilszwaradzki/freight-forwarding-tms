<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Customers\Domain\Model\Customer;
use App\Identity\Domain\Model\Role;
use App\Identity\Domain\Model\User;
use App\Identity\Infrastructure\Persistence\Doctrine\DoctrineUserRepository;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\OrganizationId;
use App\Tests\Support\ApiTestHelpers;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CsrfProtectionTest extends WebTestCase
{
    use ApiTestHelpers;

    private EntityManagerInterface $entityManager;

    private DoctrineUserRepository $userRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiClient();

        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $this->userRepository = new DoctrineUserRepository($this->entityManager);
    }

    public function testRejectsPostWithoutCsrfToken(): void
    {
        $this->createAndLoginForwarder();

        $this->client->jsonRequest('POST', '/api/customers', [
            'name' => 'Acme Corporation',
            'vatId' => null,
        ]);

        self::assertResponseStatusCodeSame(403);
        self::assertJsonStringEqualsJsonString(
            '{"error":"Invalid CSRF token."}',
            (string) $this->client->getResponse()->getContent(),
        );
    }

    public function testRejectsPostWithInvalidCsrfToken(): void
    {
        $this->createAndLoginForwarder();

        $this->client->jsonRequest(
            'POST',
            '/api/customers',
            [
                'name' => 'Acme Corporation',
                'vatId' => null,
            ],
            ['HTTP_X_CSRF_TOKEN' => 'invalid-token'],
        );

        self::assertResponseStatusCodeSame(403);
    }

    public function testAcceptsPostWithValidCsrfToken(): void
    {
        $this->createAndLoginForwarder();
        $token = $this->csrfToken();

        $this->client->jsonRequest(
            'POST',
            '/api/customers',
            [
                'name' => 'Acme Corporation',
                'vatId' => null,
            ],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );

        self::assertResponseStatusCodeSame(201);
    }

    public function testAllowsGetWithoutCsrfToken(): void
    {
        $this->createAndLoginForwarder();

        $this->client->request('GET', '/api/customers');

        self::assertResponseStatusCodeSame(200);
    }

    public function testAllowsLoginWithoutCsrfToken(): void
    {
        $this->createUser(
            'forwarder@example.com',
            'correct-password',
            Role::FORWARDER,
        );

        $this->client->jsonRequest('POST', '/api/login', [
            'email' => 'forwarder@example.com',
            'password' => 'correct-password',
        ]);

        self::assertResponseStatusCodeSame(200);
    }

    public function testRejectsPutWithoutCsrfToken(): void
    {
        $user = $this->createUser(
            'forwarder@example.com',
            'correct-password',
            Role::FORWARDER,
        );

        $customer = $this->persistCustomer(
            $user->organizationId(),
        );

        $this->login('forwarder@example.com', 'correct-password');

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

    public function testUnauthenticatedPostWithoutCsrfTokenReturnsUnauthorized(): void
    {
        $this->client->jsonRequest('POST', '/api/customers', [
            'name' => 'Acme Corporation',
            'vatId' => null,
        ]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testAllowsLogoutWithoutCsrfToken(): void
    {
        $this->createAndLoginForwarder();

        $this->client->jsonRequest('POST', '/api/logout');

        self::assertResponseStatusCodeSame(204);
    }

    private function createAndLoginForwarder(): User
    {
        $user = $this->createUser(
            'forwarder@example.com',
            'correct-password',
            Role::FORWARDER,
        );

        $this->login('forwarder@example.com', 'correct-password');

        return $user;
    }

    private function persistCustomer(
        OrganizationId $organizationId,
    ): Customer {
        $customer = new Customer(
            CustomerId::generate(),
            $organizationId,
            'Existing customer',
            null,
        );

        $this->entityManager->persist($customer);
        $this->entityManager->flush();
        $this->entityManager->clear();

        return $customer;
    }
}
