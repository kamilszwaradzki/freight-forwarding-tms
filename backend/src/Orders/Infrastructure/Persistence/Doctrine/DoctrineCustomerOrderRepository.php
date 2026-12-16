<?php

declare(strict_types=1);

namespace App\Orders\Infrastructure\Persistence\Doctrine;

use App\Orders\Domain\Model\CustomerOrder;
use App\Orders\Domain\Repository\CustomerOrderRepository;
use App\Shared\Domain\Model\CustomerOrderId;
use App\Shared\Domain\Model\OrganizationId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineCustomerOrderRepository implements CustomerOrderRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function save(CustomerOrder $customerOrder): void
    {
        $this->entityManager->persist($customerOrder);
        $this->entityManager->flush();
    }

    public function byIdInOrganization(CustomerOrderId $id, OrganizationId $organizationId): ?CustomerOrder
    {
        return $this->entityManager
            ->getRepository(CustomerOrder::class)
            ->findOneBy(['id' => $id, 'organizationId' => $organizationId]);
    }
}
