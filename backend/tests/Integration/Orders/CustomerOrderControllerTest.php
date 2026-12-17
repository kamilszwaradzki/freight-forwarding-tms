<?php

declare(strict_types=1);

namespace App\Tests\Integration\Orders;

use App\Customers\Domain\Model\Customer;
use App\Customers\Infrastructure\Persistence\Doctrine\DoctrineCustomerRepository;
use App\Identity\Domain\Model\Role;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\CustomerOrderId;
use App\Shared\Domain\Model\OrganizationId;
use App\Tests\Support\ApiTestHelpers;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class CustomerOrderControllerTest extends WebTestCase
{
    use ApiTestHelpers;

    private const PASSWORD = 'correct-password';

    private OrganizationId $organizationId;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiClient();

        $this->organizationId = OrganizationId::generate();
        $this->createUser('forwarder@example.com', self::PASSWORD, Role::FORWARDER, $this->organizationId);
        $this->createUser('user@example.com', self::PASSWORD, Role::USER, $this->organizationId);
        $this->customer = $this->saveCustomer($this->organizationId);
    }

    public function testCreatesDemoOrderAndRetrievesIt(): void
    {
        $this->login('forwarder@example.com', self::PASSWORD);

        $this->client->jsonRequest('POST', '/api/orders', $this->payload(), $this->csrfHeader());

        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $id = $this->responseJson()['id'];
        self::assertIsString($id);
        self::assertSame('/api/orders/'.$id, $this->client->getResponse()->headers->get('Location'));

        $this->client->request('GET', '/api/orders/'.$id);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $order = $this->responseJson();

        self::assertSame($id, $order['id']);
        self::assertSame((string) $this->customer->id(), $order['customerId']);
        self::assertSame('tilt', $order['trailerType']);
        self::assertSame('PO-2026/123', $order['customerReference']);

        self::assertIsArray($order['stops']);
        self::assertCount(2, $order['stops']);
        self::assertIsString($order['stops'][0]['id']);
        self::assertSame(1, $order['stops'][0]['position']);
        self::assertSame('loading', $order['stops'][0]['type']);
        self::assertSame(
            ['street' => 'ul. Grójecka 1', 'postalCode' => '02-305', 'city' => 'Warszawa', 'countryCode' => 'PL'],
            $order['stops'][0]['address'],
        );
        self::assertSame(
            ['from' => '2026-12-15T07:00:00+00:00', 'to' => '2026-12-15T11:00:00+00:00'],
            $order['stops'][0]['window'],
        );
        self::assertSame(2, $order['stops'][1]['position']);
        self::assertSame('unloading', $order['stops'][1]['type']);
        self::assertNull($order['stops'][1]['address']['street']);

        self::assertIsArray($order['cargo']);
        self::assertCount(1, $order['cargo']);
        self::assertIsString($order['cargo'][0]['id']);
        unset($order['cargo'][0]['id']);
        self::assertSame(
            ['packagingType' => 'eur_pallet', 'quantity' => 18, 'weightKg' => 9600, 'description' => 'Furniture'],
            $order['cargo'][0],
        );
    }

    public function testRegularUserCanShowOrder(): void
    {
        $this->login('forwarder@example.com', self::PASSWORD);
        $this->client->jsonRequest('POST', '/api/orders', $this->payload(), $this->csrfHeader());
        $id = $this->responseJson()['id'];

        $this->client->request('POST', '/api/logout');
        $this->login('user@example.com', self::PASSWORD);

        $this->client->request('GET', '/api/orders/'.$id);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
    }

    /**
     * @return iterable<string, array{callable(array<string, mixed>): array<string, mixed>}>
     */
    public static function invalidPayloads(): iterable
    {
        yield 'single stop' => [static function (array $payload): array {
            $payload['stops'] = [$payload['stops'][0]];

            return $payload;
        }];
        yield 'route starting with unloading' => [static function (array $payload): array {
            $payload['stops'][0]['type'] = 'unloading';

            return $payload;
        }];
        yield 'route ending with loading' => [static function (array $payload): array {
            $payload['stops'][1]['type'] = 'loading';

            return $payload;
        }];
        yield 'window going back in time' => [static function (array $payload): array {
            $payload['stops'][1]['from'] = '2026-12-14T08:00:00+01:00';
            $payload['stops'][1]['to'] = '2026-12-14T16:00:00+01:00';

            return $payload;
        }];
        yield 'window ending before it starts' => [static function (array $payload): array {
            $payload['stops'][0]['to'] = '2026-12-15T07:00:00+01:00';

            return $payload;
        }];
        yield 'date without time zone' => [static function (array $payload): array {
            $payload['stops'][0]['from'] = '2026-12-15T08:00:00';

            return $payload;
        }];
        yield 'date that is not a date' => [static function (array $payload): array {
            $payload['stops'][0]['from'] = 'tomorrow';

            return $payload;
        }];
        yield 'unknown stop type' => [static function (array $payload): array {
            $payload['stops'][0]['type'] = 'teleport';

            return $payload;
        }];
        yield 'three-letter country code' => [static function (array $payload): array {
            $payload['stops'][1]['countryCode'] = 'DEU';

            return $payload;
        }];
        yield 'blank city' => [static function (array $payload): array {
            $payload['stops'][1]['city'] = '   ';

            return $payload;
        }];
        yield 'no cargo' => [static function (array $payload): array {
            $payload['cargo'] = [];

            return $payload;
        }];
        yield 'zero quantity' => [static function (array $payload): array {
            $payload['cargo'][0]['quantity'] = 0;

            return $payload;
        }];
        yield 'unknown packaging type' => [static function (array $payload): array {
            $payload['cargo'][0]['packagingType'] = 'barrel';

            return $payload;
        }];
        yield 'unknown trailer type' => [static function (array $payload): array {
            $payload['trailerType'] = 'spaceship';

            return $payload;
        }];
        yield 'customer reference too long' => [static function (array $payload): array {
            $payload['customerReference'] = str_repeat('a', 51);

            return $payload;
        }];
        yield 'customer id that is not a uuid' => [static function (array $payload): array {
            $payload['customerId'] = 'abc';

            return $payload;
        }];
        yield 'stops that are not a list of objects' => [static function (array $payload): array {
            $payload['stops'] = 'Warszawa - Berlin';

            return $payload;
        }];
        yield 'missing cargo' => [static function (array $payload): array {
            unset($payload['cargo']);

            return $payload;
        }];
    }

    /**
     * @param callable(array<string, mixed>): array<string, mixed> $mutate
     */
    #[DataProvider('invalidPayloads')]
    public function testRejectsInvalidOrder(callable $mutate): void
    {
        $this->login('forwarder@example.com', self::PASSWORD);

        $this->client->jsonRequest('POST', '/api/orders', $mutate($this->payload()), $this->csrfHeader());

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * @return iterable<string, array{callable(array<string, mixed>): array<string, mixed>, string}>
     */
    public static function domainErrors(): iterable
    {
        yield 'route starting with unloading' => [static function (array $payload): array {
            $payload['stops'][0]['type'] = 'unloading';

            return $payload;
        }, 'Route must start with a loading stop.'];
        yield 'route ending with loading' => [static function (array $payload): array {
            $payload['stops'][1]['type'] = 'loading';

            return $payload;
        }, 'Route must end with an unloading stop.'];
        yield 'window going back in time' => [static function (array $payload): array {
            $payload['stops'][1]['from'] = '2026-12-14T08:00:00+01:00';
            $payload['stops'][1]['to'] = '2026-12-14T16:00:00+01:00';

            return $payload;
        }, 'Time window of stop 2 must not end before stop 1 starts.'];
        yield 'three-letter country code' => [static function (array $payload): array {
            $payload['stops'][1]['countryCode'] = 'DEU';

            return $payload;
        }, 'Invalid country code.'];
        yield 'zero quantity' => [static function (array $payload): array {
            $payload['cargo'][0]['quantity'] = 0;

            return $payload;
        }, 'Cargo quantity must be greater than 0.'];
        yield 'customer reference too long' => [static function (array $payload): array {
            $payload['customerReference'] = str_repeat('a', 51);

            return $payload;
        }, 'Customer reference must have at most 50 characters.'];
    }

    /**
     * @param callable(array<string, mixed>): array<string, mixed> $mutate
     */
    #[DataProvider('domainErrors')]
    public function testExplainsDomainErrors(callable $mutate, string $message): void
    {
        $this->login('forwarder@example.com', self::PASSWORD);

        $this->client->jsonRequest('POST', '/api/orders', $mutate($this->payload()), $this->csrfHeader());

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame(['error' => $message], $this->responseJson());
    }

    public function testForeignAndNonexistentCustomersAreRejectedTheSameWay(): void
    {
        $foreignCustomer = $this->saveCustomer(OrganizationId::generate());

        $this->login('forwarder@example.com', self::PASSWORD);
        $headers = $this->csrfHeader();

        $bodies = [];

        foreach ([(string) $foreignCustomer->id(), (string) CustomerId::generate()] as $customerId) {
            $payload = $this->payload();
            $payload['customerId'] = $customerId;

            $this->client->jsonRequest('POST', '/api/orders', $payload, $headers);

            self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

            $bodies[] = (string) $this->client->getResponse()->getContent();
        }

        self::assertSame($bodies[0], $bodies[1]);
        self::assertJsonStringEqualsJsonString('{"error":"Unknown customer."}', $bodies[0]);
    }

    public function testRegularUserCannotCreateOrder(): void
    {
        $this->login('user@example.com', self::PASSWORD);

        $this->client->jsonRequest('POST', '/api/orders', $this->payload(), $this->csrfHeader());

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testRequiresLoginToCreateOrder(): void
    {
        $this->client->jsonRequest('POST', '/api/orders', $this->payload());

        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unknownOrderIds(): iterable
    {
        yield 'nonexistent' => [(string) CustomerOrderId::generate()];
        yield 'not a uuid' => ['abc'];
    }

    #[DataProvider('unknownOrderIds')]
    public function testReturnsNotFoundForUnknownOrder(string $id): void
    {
        $this->login('user@example.com', self::PASSWORD);

        $this->client->request('GET', '/api/orders/'.$id);

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        self::assertJsonStringEqualsJsonString('{"error":"Not found."}', (string) $this->client->getResponse()->getContent());
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'customerId' => (string) $this->customer->id(),
            'trailerType' => 'tilt',
            'customerReference' => 'PO-2026/123',
            'stops' => [
                [
                    'type' => 'loading',
                    'street' => 'ul. Grójecka 1',
                    'postalCode' => '02-305',
                    'city' => 'Warszawa',
                    'countryCode' => 'PL',
                    'from' => '2026-12-15T08:00:00+01:00',
                    'to' => '2026-12-15T12:00:00+01:00',
                ],
                [
                    'type' => 'unloading',
                    'postalCode' => '10115',
                    'city' => 'Berlin',
                    'countryCode' => 'DE',
                    'from' => '2026-12-16T08:00:00+01:00',
                    'to' => '2026-12-16T16:00:00+01:00',
                ],
            ],
            'cargo' => [
                [
                    'packagingType' => 'eur_pallet',
                    'quantity' => 18,
                    'weightKg' => 9600,
                    'description' => 'Furniture',
                ],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function csrfHeader(): array
    {
        return ['HTTP_X_CSRF_TOKEN' => $this->csrfToken()];
    }

    private function saveCustomer(OrganizationId $organizationId): Customer
    {
        $customer = new Customer(CustomerId::generate(), $organizationId, 'Polmeble Sp. z o.o.', null);

        new DoctrineCustomerRepository($this->entityManager)->save($customer);
        $this->entityManager->clear();

        return $customer;
    }
}
