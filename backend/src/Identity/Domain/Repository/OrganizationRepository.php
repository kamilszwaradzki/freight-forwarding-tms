<?php

declare(strict_types=1);

namespace App\Identity\Domain\Repository;

use App\Identity\Domain\Model\Organization;
use App\Shared\Domain\Model\OrganizationId;

interface OrganizationRepository
{
    public function save(Organization $org): void;

    public function byId(OrganizationId $orgId): ?Organization;
}
