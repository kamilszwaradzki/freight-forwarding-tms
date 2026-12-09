<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Infrastructure;

use App\Identity\Domain\Model\Organization;
use App\Identity\Domain\Model\Role;
use App\Identity\Domain\Model\User;
use App\Identity\Infrastructure\Persistence\Doctrine\DoctrineUserRepository;
use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\UserId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DoctrineUserRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);
    }

    public function testSavesAndFindsUserByIdAndEmail(): void
    {
        $users = new DoctrineUserRepository($this->entityManager);

        $organization = new Organization(OrganizationId::generate(), 'test_org');
        $email = new Email('email@example.com');
        $passwordHash = 'hashed-password';
        $role = Role::USER;

        $user = new User(UserId::generate(), $organization->id(), $email, $passwordHash, $role);
        $users->save($user);

        $this->entityManager->clear();

        $byId = $users->byId($user->id());
        $this->assertNotNull($byId);
        $this->assertTrue($byId->id()->equals($user->id()));

        $byEmail = $users->byEmail($email);
        $this->assertNotNull($byEmail);
        $this->assertTrue($byEmail->id()->equals($user->id()));
        $this->assertTrue($byEmail->organizationId()->equals($organization->id()));
        $this->assertSame($email->value(), $byEmail->email()->value());
        $this->assertSame($role, $byEmail->role());
        $this->assertSame($passwordHash, $byEmail->passwordHash());
    }

    public function testReturnsNullForUnknownId(): void
    {
        $users = new DoctrineUserRepository($this->entityManager);

        $this->assertNull($users->byId(UserId::generate()));
    }

    public function testReturnsNullWhenUserBelongsToDifferentOrganization(): void
    {
        $users = new DoctrineUserRepository($this->entityManager);

        $organizationA = new Organization(OrganizationId::generate(), 'organization_a');
        $organizationB = new Organization(OrganizationId::generate(), 'organization_b');

        $userB = new User(
            UserId::generate(),
            $organizationB->id(),
            new Email('user-b@example.com'),
            'hashed-password',
            Role::USER,
        );

        $users->save($userB);

        $this->entityManager->clear();

        $result = $users->byIdInOrganization(
            $userB->id(),
            $organizationA->id(),
        );

        self::assertNull($result);
    }
}
