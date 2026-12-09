<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Filter;

use App\Shared\Application\Tenant\CurrentTenant;
use App\Shared\Application\Tenant\NoTenantInContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::REQUEST, priority: 0)]
final readonly class EnableTenantFilter
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CurrentTenant $currentTenant,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $filters = $this->entityManager->getFilters();

        try {
            $organizationId = $this->currentTenant->organizationId();
        } catch (NoTenantInContext) {
            if ($filters->isEnabled('tenant')) {
                $filters->disable('tenant');
            }

            return;
        }

        $filters
            ->enable('tenant')
            ->setParameter('organizationId', (string) $organizationId);
    }
}
