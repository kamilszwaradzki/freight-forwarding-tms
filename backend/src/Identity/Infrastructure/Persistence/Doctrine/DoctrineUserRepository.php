<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence\Doctrine;

use App\Identity\Domain\Model\User;
use App\Identity\Domain\Repository\UserRepository;
use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\UserId;
use LogicException;

final class DoctrineUserRepository implements UserRepository
{
    public function save(User $usr): void
    {
        throw new LogicException('Not implemented yet.');
    }

    public function byId(UserId $usrId): ?User
    {
        throw new LogicException('Not implemented yet.');
    }

    public function byEmail(Email $email): ?User
    {
        throw new LogicException('Not implemented yet.');
    }
}
