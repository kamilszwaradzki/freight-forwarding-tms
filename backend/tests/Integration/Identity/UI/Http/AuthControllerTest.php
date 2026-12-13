<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\UI\Http;

use App\Identity\Domain\Model\Role;
use App\Identity\Infrastructure\Persistence\Doctrine\DoctrineUserRepository;
use App\Tests\Support\ApiTestHelpers;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AuthControllerTest extends WebTestCase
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

    public function testLoginReturnsUserWithoutPasswordHash(): void
    {
        $password = 'correct-password';
        $user = $this->createUser('email@example.com', $password);

        $this->client->jsonRequest('POST', '/api/login', [
            'email' => 'email@example.com',
            'password' => $password,
        ]);

        self::assertResponseStatusCodeSame(200);

        $response = json_decode(
            (string) $this->client->getResponse()->getContent(),
            true
        );

        self::assertSame((string) $user->id(), $response['id']);
        self::assertSame('email@example.com', $response['email']);
        self::assertSame(Role::USER->value, $response['role']);
        self::assertArrayNotHasKey('passwordHash', $response);
    }

    public function testWrongPasswordAndUnknownEmailGiveTheSameResponse(): void
    {
        $this->createUser('email@example.com', 'correct-password');

        $this->client->jsonRequest('POST', '/api/login', [
            'email' => 'email@example.com',
            'password' => 'wrong-password',
        ]);

        self::assertResponseStatusCodeSame(401);
        $wrongPasswordResponse = (string) $this->client->getResponse()->getContent();

        $this->client->jsonRequest('POST', '/api/login', [
            'email' => 'unknown@example.com',
            'password' => 'wrong-password',
        ]);

        self::assertResponseStatusCodeSame(401);
        $unknownEmailResponse = (string) $this->client->getResponse()->getContent();

        self::assertSame($wrongPasswordResponse, $unknownEmailResponse);
    }

    public function testMalformedEmailGives401(): void
    {
        $this->client->jsonRequest('POST', '/api/login', [
            'email' => 'abc',
            'password' => 'wrong-password',
        ]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testMeRequiresLogin(): void
    {
        $this->client->jsonRequest('GET', '/api/me');

        self::assertResponseStatusCodeSame(401);
    }

    public function testLogoutEndsSession(): void
    {
        $password = 'correct-password';
        $this->createUser('email@example.com', $password);

        $this->client->jsonRequest('POST', '/api/login', [
            'email' => 'email@example.com',
            'password' => $password,
        ]);

        self::assertResponseStatusCodeSame(200);

        $this->client->jsonRequest('GET', '/api/me');
        self::assertResponseStatusCodeSame(200);

        $this->client->jsonRequest('POST', '/api/logout');
        self::assertResponseStatusCodeSame(204);

        $this->client->jsonRequest('GET', '/api/me');
        self::assertResponseStatusCodeSame(401);
    }

    public function testSixthFailedAttemptIsThrottled(): void
    {
        $this->createUser('email@example.com', 'correct-password');

        for ($attempt = 1; $attempt <= 5; ++$attempt) {
            $this->client->jsonRequest('POST', '/api/login', [
                'email' => 'email@example.com',
                'password' => 'wrong-password',
            ]);

            self::assertResponseStatusCodeSame(401);
        }

        $this->client->jsonRequest('POST', '/api/login', [
            'email' => 'email@example.com',
            'password' => 'wrong-password',
        ]);

        self::assertResponseStatusCodeSame(429);
    }
}
