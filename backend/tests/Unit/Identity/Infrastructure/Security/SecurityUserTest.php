<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Infrastructure\Security;

use App\Identity\Domain\Model\Role;
use App\Identity\Domain\Model\User;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\UserId;
use PHPUnit\Framework\TestCase;

final class SecurityUserTest extends TestCase
{
    public function testRoleIsMappedToSymfonyRole(): void
    {
        $user = $this->createUser(
            email: 'forwarder@example.com',
            role: Role::FORWARDER,
        );

        $securityUser = SecurityUser::fromUser($user);

        self::assertSame(['ROLE_FORWARDER'], $securityUser->getRoles());
    }

    public function testUserIdentifierReturnsNormalizedEmail(): void
    {
        $user = $this->createUser(
            email: '  USER@Example.COM  ',
            role: Role::USER,
        );

        $securityUser = SecurityUser::fromUser($user);

        self::assertSame(
            'user@example.com',
            $securityUser->getUserIdentifier()
        );
    }

    private function createUser(string $email, Role $role): User
    {
        return new User(
            UserId::generate(),
            OrganizationId::generate(),
            new Email($email),
            'password-hash',
            $role,
        );
    }
}
