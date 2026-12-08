<?php

declare(strict_types=1);

namespace App\Identity\Domain\Model;

use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\UserId;

final class User
{
    public function __construct(private UserId $id, private OrganizationId $organizationId, private Email $email, private string $passwordHash, private Role $role)
    {
    }

    public function id(): UserId
    {
        return $this->id;
    }

    public function organizationId(): OrganizationId
    {
        return $this->organizationId;
    }

    public function email(): Email
    {
        return $this->email;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function role(): Role
    {
        return $this->role;
    }
}
