<?php

declare(strict_types=1);

namespace App\Identity\Domain\Model;

use App\Shared\Domain\Model\OrganizationId;

final class Organization
{
    public function __construct(private OrganizationId $id, private string $name)
    {
    }

    public function id(): OrganizationId
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }
}
