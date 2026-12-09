<?php

declare(strict_types=1);

namespace App\Identity\UI\Security;

use App\Shared\Application\Tenant\CurrentTenant;
use App\Shared\Application\Tenant\NoTenantInContext;
use App\Shared\Domain\Model\OrganizationId;
use Symfony\Bundle\SecurityBundle\Security;

final readonly class SecurityCurrentTenant implements CurrentTenant
{
    public function __construct(
        private Security $security,
    ) {
    }

    public function organizationId(): OrganizationId
    {
        $user = $this->security->getUser();

        if (!$user instanceof SecurityUser) {
            throw new NoTenantInContext();
        }

        return OrganizationId::fromString($user->organizationId());
    }
}
