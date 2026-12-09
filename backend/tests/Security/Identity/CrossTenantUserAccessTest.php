<?php

declare(strict_types=1);

namespace App\Tests\Security\Identity;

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
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

final class CrossTenantUserAccessTest extends WebTestCase
{
    private KernelBrowser $client;

    private EntityManagerInterface $entityManager;

    private PasswordHasherInterface $hasher;

    private DoctrineUserRepository $userRepository;

    private DoctrineOrganizationRepository $organizationRepository;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        $container = static::getContainer();

        $this->entityManager = $container->get(EntityManagerInterface::class);

        $this->hasher = $container
            ->get(PasswordHasherFactoryInterface::class)
            ->getPasswordHasher(PasswordAuthenticatedUserInterface::class);

        $this->userRepository = new DoctrineUserRepository($this->entityManager);
        $this->organizationRepository = new DoctrineOrganizationRepository($this->entityManager);
    }

    public function testForeignUserIsIndistinguishableFromNonexistent(): void
    {
        $organizationA = $this->createOrganization('organization_a');
        $organizationB = $this->createOrganization('organization_b');

        $this->createUser('user-a@example.com', 'password', $organizationA->id());
        $userB = $this->createUser('user-b@example.com', 'password', $organizationB->id());

        // We force a read from the database instead of using the Doctrine identity map.
        $this->entityManager->clear();

        $this->authenticate('user-a@example.com', 'password');

        $responseBodies = [];

        foreach ([
            (string) $userB->id(),
            (string) UserId::generate(),
            'abc',
        ] as $id) {
            $this->client->request('GET', '/api/users/'.$id);

            self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

            $responseBodies[] = (string) $this->client->getResponse()->getContent();
        }

        self::assertSame($responseBodies[0], $responseBodies[1]);
        self::assertSame($responseBodies[1], $responseBodies[2]);
    }

    public function testUserCanSeeUserFromOwnOrganization(): void
    {
        $organization = $this->createOrganization('organization_a');
        $user = $this->createUser('user-a@example.com', 'password', $organization->id());

        $this->entityManager->clear();

        $this->authenticate('user-a@example.com', 'password');

        $this->client->request('GET', '/api/users/'.(string) $user->id());

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $response = json_decode(
            (string) $this->client->getResponse()->getContent(),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );

        self::assertSame((string) $user->id(), $response['id']);
        self::assertArrayNotHasKey('passwordHash', $response);
    }

    private function authenticate(string $email, string $password): void
    {
        $this->client->jsonRequest('POST', '/api/login', [
            'email' => $email,
            'password' => $password,
        ]);

        self::assertResponseIsSuccessful();
    }

    private function createOrganization(string $name): Organization
    {
        $organization = new Organization(OrganizationId::generate(), $name);

        $this->organizationRepository->save($organization);

        return $organization;
    }

    private function createUser(
        string $email,
        string $password,
        OrganizationId $organizationId,
    ): User {
        $user = new User(
            UserId::generate(),
            $organizationId,
            new Email($email),
            $this->hasher->hash($password),
            Role::USER,
        );

        $this->userRepository->save($user);

        return $user;
    }
}
