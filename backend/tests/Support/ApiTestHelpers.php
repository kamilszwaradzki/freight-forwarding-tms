<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Identity\Domain\Model\Organization;
use App\Identity\Domain\Model\Role;
use App\Identity\Domain\Model\User;
use App\Identity\Infrastructure\Persistence\Doctrine\DoctrineOrganizationRepository;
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

/**
 * @phpstan-require-extends WebTestCase
 */
trait ApiTestHelpers
{
    private KernelBrowser $client;

    private EntityManagerInterface $entityManager;

    private PasswordHasherInterface $hasher;

    private function setUpApiClient(): void
    {
        $this->client = static::createClient();

        $container = static::getContainer();

        $container->get('cache.rate_limiter')->clear();

        $this->entityManager = $container->get(EntityManagerInterface::class);

        $this->hasher = $container
            ->get(PasswordHasherFactoryInterface::class)
            ->getPasswordHasher(PasswordAuthenticatedUserInterface::class);
    }

    private function createUser(
        string $email,
        string $password = 'test-password-hash',
        Role $role = Role::USER,
        ?OrganizationId $organizationId = null,
    ): User {
        $user = new User(
            UserId::generate(),
            $organizationId ?? OrganizationId::generate(),
            new Email($email),
            $this->hasher->hash($password),
            $role,
        );

        new DoctrineUserRepository($this->entityManager)->save($user);

        $this->entityManager->clear();

        return $user;
    }

    private function createOrganization(string $name): Organization
    {
        $organization = new Organization(OrganizationId::generate(), $name);

        new DoctrineOrganizationRepository($this->entityManager)->save($organization);

        return $organization;
    }

    private function login(string $email, string $password): void
    {
        $this->client->jsonRequest('POST', '/api/login', [
            'email' => $email,
            'password' => $password,
        ]);

        self::assertResponseStatusCodeSame(200);
    }

    private function csrfToken(): string
    {
        $this->client->request('GET', '/api/csrf-token');

        self::assertResponseStatusCodeSame(200);

        $response = json_decode(
            (string) $this->client->getResponse()->getContent(),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );

        self::assertIsArray($response);
        self::assertArrayHasKey('token', $response);
        self::assertIsString($response['token']);

        return $response['token'];
    }

    /**
     * Requests leave the tenant filter enabled for the logged-in organization; test assertions must see all rows.
     */
    private function disableTenantFilter(): void
    {
        $filters = $this->entityManager->getFilters();

        if ($filters->isEnabled('tenant')) {
            $filters->disable('tenant');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function responseJson(): array
    {
        $response = json_decode(
            (string) $this->client->getResponse()->getContent(),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );

        self::assertIsArray($response);

        return $response;
    }
}
