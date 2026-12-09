<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\UI\Http;

use App\Identity\Domain\Model\Organization;
use App\Identity\Domain\Model\Role;
use App\Identity\Domain\Model\User;
use App\Identity\Infrastructure\Persistence\Doctrine\DoctrineUserRepository;
use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\UserId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

final class AuthControllerTest extends WebTestCase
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

    private function createUser(
        string $email,
        string $password,
    ): User {
        $hash = $this->hasher->hash($password);

        $users = new DoctrineUserRepository($this->entityManager);

        $organization = new Organization(
            OrganizationId::generate(),
            'test_org'
        );

        $user = new User(
            UserId::generate(),
            $organization->id(),
            new Email($email),
            $hash,
            Role::USER
        );

        $users->save($user);

        $this->entityManager->clear();

        return $user;
    }
}
