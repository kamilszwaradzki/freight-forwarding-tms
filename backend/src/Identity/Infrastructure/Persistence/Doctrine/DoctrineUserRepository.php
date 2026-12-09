<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence\Doctrine;

use App\Identity\Domain\Model\User;
use App\Identity\Domain\Repository\UserRepository;
use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\UserId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineUserRepository implements UserRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function save(User $usr): void
    {
        $this->entityManager->persist($usr);
        $this->entityManager->flush();
    }

    public function byId(UserId $usrId): ?User
    {
        return $this->entityManager->find(User::class, $usrId);
    }

    public function byEmail(Email $email): ?User
    {
        return $this->entityManager
            ->getRepository(User::class)
            ->findOneBy([
                'email.email' => $email->value(),
            ]);
    }

    public function byIdInOrganization(UserId $id, OrganizationId $organizationId): ?User
    {
        return $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['id' => $id, 'organizationId' => $organizationId]);
    }
}
