<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Infrastructure\Persistence\Doctrine;

use App\Identity\Domain\Model\Organization;
use App\Identity\Domain\Model\Role;
use App\Identity\Domain\Model\User;
use App\Identity\Infrastructure\Persistence\Doctrine\DoctrineOrganizationRepository;
use App\Identity\Infrastructure\Persistence\Doctrine\DoctrineUserRepository;
use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\UserId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class TenantFilterTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private DoctrineUserRepository $userRepository;

    private DoctrineOrganizationRepository $organizationRepository;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $this->userRepository = new DoctrineUserRepository($this->entityManager);
        $this->organizationRepository = new DoctrineOrganizationRepository($this->entityManager);
    }

    protected function tearDown(): void
    {
        $filters = $this->entityManager->getFilters();

        if ($filters->isEnabled('tenant')) {
            $filters->disable('tenant');
        }

        parent::tearDown();
    }

    public function testOnlyUsersFromCurrentOrganizationAreReturned(): void
    {
        $organizationA = $this->createOrganization('organization_a');
        $organizationB = $this->createOrganization('organization_b');

        $userA = $this->createUser('user-a@example.com', $organizationA->id());
        $this->createUser('user-b@example.com', $organizationB->id());

        $userAId = (string) $userA->id();

        $this->entityManager->clear();

        $this->entityManager
            ->getFilters()
            ->enable('tenant')
            ->setParameter('organizationId', (string) $organizationA->id());

        $users = $this->entityManager
            ->getRepository(User::class)
            ->findAll();

        self::assertCount(1, $users);
        self::assertSame($userAId, (string) $users[0]->id());
    }

    private function createOrganization(string $name): Organization
    {
        $organization = new Organization(OrganizationId::generate(), $name);

        $this->organizationRepository->save($organization);

        return $organization;
    }

    private function createUser(string $email, OrganizationId $organizationId): User
    {
        $user = new User(
            UserId::generate(),
            $organizationId,
            new Email($email),
            'test-password-hash',
            Role::USER,
        );

        $this->userRepository->save($user);

        return $user;
    }
}
