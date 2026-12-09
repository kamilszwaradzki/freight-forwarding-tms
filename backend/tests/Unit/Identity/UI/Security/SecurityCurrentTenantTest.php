<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\UI\Security;

use App\Identity\UI\Security\SecurityCurrentTenant;
use App\Identity\UI\Security\SecurityUser;
use App\Shared\Application\Tenant\NoTenantInContext;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\UserId;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

final class SecurityCurrentTenantTest extends TestCase
{
    public function testReturnsOrganizationIdOfAuthenticatedUser(): void
    {
        $organizationId = OrganizationId::generate();

        $user = new SecurityUser(
            (string) UserId::generate(),
            (string) $organizationId,
            'user@example.com',
            'user',
            'password-hash',
        );

        $security = $this->createStub(Security::class);
        $security
            ->method('getUser')
            ->willReturn($user);

        $currentTenant = new SecurityCurrentTenant($security);

        self::assertTrue($organizationId->equals($currentTenant->organizationId()));
    }

    public function testThrowsWhenNoUserIsAuthenticated(): void
    {
        $security = $this->createStub(Security::class);
        $security
            ->method('getUser')
            ->willReturn(null);

        $currentTenant = new SecurityCurrentTenant($security);

        $this->expectException(NoTenantInContext::class);

        $currentTenant->organizationId();
    }
}
