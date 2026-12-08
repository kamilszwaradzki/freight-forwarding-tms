<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence\Doctrine;

use App\Identity\Domain\Model\Organization;
use App\Identity\Domain\Repository\OrganizationRepository;
use App\Shared\Domain\Model\OrganizationId;
use LogicException;

final class DoctrineOrganizationRepository implements OrganizationRepository
{
    public function save(Organization $org): void
    {
        throw new LogicException('Not implemented yet.');
    }

    public function byId(OrganizationId $orgId): ?Organization
    {
        throw new LogicException('Not implemented yet.');
    }
}
