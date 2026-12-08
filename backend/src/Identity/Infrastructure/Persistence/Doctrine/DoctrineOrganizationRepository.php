<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence\Doctrine;

use App\Identity\Domain\Model\Organization;
use App\Identity\Domain\Repository\OrganizationRepository;
use App\Shared\Domain\Model\OrganizationId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineOrganizationRepository implements OrganizationRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function save(Organization $org): void
    {
        $this->entityManager->persist($org);
        $this->entityManager->flush();
    }

    public function byId(OrganizationId $orgId): ?Organization
    {
        return $this->entityManager->find(Organization::class, $orgId);
    }
}
