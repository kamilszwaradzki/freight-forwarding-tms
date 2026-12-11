<?php

declare(strict_types=1);

namespace App\Customers\UI\Http;

use App\Customers\Domain\Model\Customer;
use App\Customers\Domain\Repository\CustomerRepository;
use App\Shared\Application\Tenant\CurrentTenant;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

final readonly class ListCustomersController
{
    public function __construct(
        private CustomerRepository $customers,
        private CurrentTenant $currentTenant,
    ) {
    }

    #[Route('/customers', name: 'customers_list', methods: ['GET'])]
    public function __invoke(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)]
        ListCustomersQuery $query = new ListCustomersQuery(),
    ): JsonResponse {
        $organizationId = $this->currentTenant->organizationId();

        $customers = $this->customers->listForOrganization(
            $organizationId,
            $query->page,
            $query->limit,
        );

        $items = array_map(
            static fn (Customer $customer): array => [
                'id' => (string) $customer->id(),
                'name' => $customer->name(),
                'vatId' => $customer->vatId(),
            ],
            $customers,
        );

        return new JsonResponse([
            'items' => $items,
            'page' => $query->page,
            'limit' => $query->limit,
            'total' => $this->customers->countForOrganization($organizationId),
        ]);
    }
}
