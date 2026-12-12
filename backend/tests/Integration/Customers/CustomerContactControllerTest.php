<?php

declare(strict_types=1);

namespace App\Tests\Integration\Customers;

use App\Customers\Domain\Model\Customer;
use App\Identity\Domain\Model\Role;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\OrganizationId;
use App\Tests\Support\ApiTestHelpers;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CustomerContactControllerTest extends WebTestCase
{
    use ApiTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiClient();
    }

    public function testCreatesContactWithPhoneAndRetrievesIt(): void
    {
        $password = 'correct-password';
        $user = $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $customer = $this->persistCustomer($user->organizationId(), 'Acme');

        $this->login('forwarder@example.com', $password);
        $token = $this->csrfToken();

        $this->client->jsonRequest(
            'POST',
            '/api/customers/'.$customer->id().'/contacts',
            [
                'name' => 'John Smith',
                'email' => 'john@example.com',
                'phone' => '+48123123123',
            ],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );

        self::assertResponseStatusCodeSame(201);

        $this->client->jsonRequest(
            'GET',
            '/api/customers/'.$customer->id(),
        );

        self::assertResponseStatusCodeSame(200);

        $response = $this->responseJson();
        self::assertJsonStringEqualsJsonString(
            json_encode([
                'id' => (string) $customer->id(),
                'name' => 'Acme',
                'vatId' => null,
                'contacts' => [
                    [
                        'id' => $response['contacts'][0]['id'],
                        'name' => 'John Smith',
                        'email' => 'john@example.com',
                        'phone' => '+48123123123',
                    ],
                ],
            ], \JSON_THROW_ON_ERROR),
            (string) $this->client->getResponse()->getContent(),
        );
    }

    public function testCreatesContactWithoutPhone(): void
    {
        $password = 'correct-password';
        $user = $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $customer = $this->persistCustomer($user->organizationId(), 'Acme');

        $this->login('forwarder@example.com', $password);
        $token = $this->csrfToken();

        $this->client->jsonRequest(
            'POST',
            '/api/customers/'.$customer->id().'/contacts',
            [
                'name' => 'John Smith',
                'email' => 'john@example.com',
                'phone' => null,
            ],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );

        self::assertResponseStatusCodeSame(201);

        $this->client->jsonRequest('GET', '/api/customers/'.$customer->id());

        self::assertResponseStatusCodeSame(200);

        $response = $this->responseJson();

        self::assertCount(1, $response['contacts']);
        self::assertSame('John Smith', $response['contacts'][0]['name']);
        self::assertSame('john@example.com', $response['contacts'][0]['email']);
        self::assertNull($response['contacts'][0]['phone']);
    }

    public function testRejectsContactWithInvalidEmail(): void
    {
        $password = 'correct-password';
        $user = $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $customer = $this->persistCustomer($user->organizationId(), 'Acme');

        $this->login('forwarder@example.com', $password);
        $token = $this->csrfToken();

        $this->client->jsonRequest(
            'POST',
            '/api/customers/'.$customer->id().'/contacts',
            [
                'name' => 'John Smith',
                'email' => 'invalid-email',
                'phone' => null,
            ],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );

        self::assertResponseStatusCodeSame(422);

        $this->client->jsonRequest('GET', '/api/customers/'.$customer->id());

        self::assertResponseStatusCodeSame(200);
        self::assertSame([], $this->responseJson()['contacts']);
    }

    public function testRejectsContactWithInvalidPhone(): void
    {
        $password = 'correct-password';
        $user = $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $customer = $this->persistCustomer($user->organizationId(), 'Acme');

        $this->login('forwarder@example.com', $password);
        $token = $this->csrfToken();

        $this->client->jsonRequest(
            'POST',
            '/api/customers/'.$customer->id().'/contacts',
            [
                'name' => 'John Smith',
                'email' => 'john@example.com',
                'phone' => 'abc',
            ],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );

        self::assertResponseStatusCodeSame(422);

        $this->client->jsonRequest('GET', '/api/customers/'.$customer->id());

        self::assertResponseStatusCodeSame(200);
        self::assertSame([], $this->responseJson()['contacts']);
    }

    public function testReturnsNotFoundWhenCreatingContactForNonexistentCustomer(): void
    {
        $password = 'correct-password';
        $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $this->login('forwarder@example.com', $password);
        $token = $this->csrfToken();

        $customerId = CustomerId::generate();

        $this->client->jsonRequest(
            'POST',
            '/api/customers/'.$customerId.'/contacts',
            [
                'name' => 'John Smith',
                'email' => 'john@example.com',
                'phone' => null,
            ],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );

        self::assertResponseStatusCodeSame(404);

        self::assertJsonStringEqualsJsonString(
            '{"error":"Not found."}',
            (string) $this->client->getResponse()->getContent(),
        );
    }

    public function testRemovesContact(): void
    {
        $password = 'correct-password';
        $user = $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $customer = $this->persistCustomer($user->organizationId(), 'Acme');

        $this->login('forwarder@example.com', $password);
        $token = $this->csrfToken();

        $contactId = $this->createContact((string) $customer->id(), $token);

        $this->client->jsonRequest(
            'DELETE',
            '/api/customers/'.$customer->id().'/contacts/'.$contactId,
            [],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );

        self::assertResponseStatusCodeSame(204);

        $this->client->jsonRequest('GET', '/api/customers/'.$customer->id());

        self::assertResponseStatusCodeSame(200);
        self::assertSame([], $this->responseJson()['contacts']);
    }

    public function testReturnsNotFoundWhenRemovingNonexistentContact(): void
    {
        $password = 'correct-password';
        $user = $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $customer = $this->persistCustomer($user->organizationId(), 'Acme');

        $this->login('forwarder@example.com', $password);
        $token = $this->csrfToken();

        $contactId = '01900000-0000-7000-8000-000000000001';

        $this->client->jsonRequest(
            'DELETE',
            '/api/customers/'.$customer->id().'/contacts/'.$contactId,
            [],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );

        self::assertResponseStatusCodeSame(404);

        self::assertJsonStringEqualsJsonString(
            '{"error":"Not found."}',
            (string) $this->client->getResponse()->getContent(),
        );
    }

    public function testRegularUserCannotCreateOrRemoveContact(): void
    {
        $password = 'correct-password';
        $user = $this->createUser(
            'user@example.com',
            $password,
            Role::USER,
        );

        $customer = $this->persistCustomer($user->organizationId(), 'Acme');

        $this->login('user@example.com', $password);

        $token = $this->csrfToken();

        $this->client->jsonRequest(
            'POST',
            '/api/customers/'.$customer->id().'/contacts',
            [
                'name' => 'John Smith',
                'email' => 'john@example.com',
                'phone' => null,
            ],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );

        self::assertResponseStatusCodeSame(403);

        $this->client->jsonRequest(
            'DELETE',
            '/api/customers/'.$customer->id().'/contacts/01900000-0000-7000-8000-000000000001',
            [],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );

        self::assertResponseStatusCodeSame(403);
    }

    public function testCannotCreateContactForCustomerFromAnotherOrganization(): void
    {
        $password = 'correct-password';

        $forwarder = $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $otherUser = $this->createUser(
            'other@example.com',
            $password,
            Role::FORWARDER,
        );

        $otherCustomer = $this->persistCustomer(
            $otherUser->organizationId(),
            'Other organization',
        );

        $this->login('forwarder@example.com', $password);
        $token = $this->csrfToken();

        $this->client->jsonRequest(
            'POST',
            '/api/customers/'.$otherCustomer->id().'/contacts',
            [
                'name' => 'John Smith',
                'email' => 'john@example.com',
                'phone' => null,
            ],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );

        self::assertResponseStatusCodeSame(404);
    }

    public function testCannotRemoveContactBelongingToAnotherCustomer(): void
    {
        $password = 'correct-password';
        $user = $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $organizationId = $user->organizationId();

        $firstCustomer = $this->persistCustomer($organizationId, 'First customer');
        $secondCustomer = $this->persistCustomer($organizationId, 'Second customer');

        $this->login('forwarder@example.com', $password);
        $token = $this->csrfToken();

        $contactId = $this->createContact((string) $secondCustomer->id(), $token);

        $this->client->jsonRequest(
            'DELETE',
            '/api/customers/'.$firstCustomer->id().'/contacts/'.$contactId,
            [],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );

        self::assertResponseStatusCodeSame(404);

        $this->client->jsonRequest('GET', '/api/customers/'.$secondCustomer->id());

        self::assertResponseStatusCodeSame(200);
        self::assertCount(1, $this->responseJson()['contacts']);

        $this->client->jsonRequest('GET', '/api/customers/'.$firstCustomer->id());

        self::assertResponseStatusCodeSame(200);
        self::assertSame([], $this->responseJson()['contacts']);
    }

    public function testCannotCreateContactWithInvalidEmail(): void
    {
        $password = 'correct-password';

        $forwarder = $this->createUser(
            'forwarder@example.com',
            $password,
            Role::FORWARDER,
        );

        $customer = $this->persistCustomer(
            $forwarder->organizationId(),
            'Forwarder organization',
        );

        $this->login('forwarder@example.com', $password);
        $token = $this->csrfToken();

        $this->client->jsonRequest(
            'POST',
            '/api/customers/'.$customer->id().'/contacts',
            [
                'name' => 'John Smith',
                'email' => 'a..b@example.com',
                'phone' => null,
            ],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );

        self::assertResponseStatusCodeSame(422);
    }

    private function persistCustomer(
        OrganizationId $organizationId,
        string $name,
    ): Customer {
        $customer = new Customer(
            CustomerId::generate(),
            $organizationId,
            $name,
            null,
        );

        $this->entityManager->persist($customer);
        $this->entityManager->flush();
        $this->entityManager->clear();

        return $customer;
    }

    private function createContact(string $customerId, string $token): string
    {
        $this->client->jsonRequest(
            'POST',
            '/api/customers/'.$customerId.'/contacts',
            [
                'name' => 'John Smith',
                'email' => 'john@example.com',
                'phone' => null,
            ],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );

        self::assertResponseStatusCodeSame(201);

        $response = $this->responseJson();

        self::assertArrayHasKey('id', $response);

        return $response['id'];
    }
}
