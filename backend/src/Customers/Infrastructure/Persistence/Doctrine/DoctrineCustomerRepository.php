<?php

declare(strict_types=1);

namespace App\Customers\Infrastructure\Persistence\Doctrine;

use App\Customers\Domain\Model\Customer;
use App\Customers\Domain\Repository\CustomerRepository;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\OrganizationId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineCustomerRepository implements CustomerRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function save(Customer $customer): void
    {
        $this->entityManager->persist($customer);
        $this->entityManager->flush();
    }

    public function byIdInOrganization(CustomerId $id, OrganizationId $organizationId): ?Customer
    {
        return $this->entityManager
            ->getRepository(Customer::class)
            ->findOneBy(['id' => $id, 'organizationId' => $organizationId]);
    }

    public function listForOrganization(OrganizationId $organizationId, int $page, int $limit): array
    {
        return $this->entityManager
            ->getRepository(Customer::class)
            ->findBy(['organizationId' => $organizationId], ['name' => 'ASC', 'id' => 'ASC'], $limit, ($page - 1) * $limit);
    }

    public function countForOrganization(OrganizationId $organizationId): int
    {
        return $this->entityManager
            ->getRepository(Customer::class)
            ->count(['organizationId' => $organizationId]);
    }
}
