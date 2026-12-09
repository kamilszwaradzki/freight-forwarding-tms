<?php

declare(strict_types=1);

namespace App\Identity\Domain\Repository;

use App\Identity\Domain\Model\User;
use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\UserId;

interface UserRepository
{
    public function save(User $user): void;

    public function byId(UserId $id): ?User;

    public function byEmail(Email $email): ?User;

    public function byIdInOrganization(
        UserId $userId,
        OrganizationId $organizationId,
    ): ?User;
}
