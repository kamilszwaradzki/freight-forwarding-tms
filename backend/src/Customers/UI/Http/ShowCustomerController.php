<?php

declare(strict_types=1);

namespace App\Customers\UI\Http;

use App\Customers\Domain\Model\CustomerContact;
use App\Customers\Domain\Repository\CustomerRepository;
use App\Shared\Application\Tenant\CurrentTenant;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\InvalidId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final readonly class ShowCustomerController
{
    public function __construct(
        private CustomerRepository $customers,
        private CurrentTenant $currentTenant,
    ) {
    }

    #[Route('/customers/{id}', name: 'customers_show', methods: ['GET'])]
    public function __invoke(string $id): JsonResponse
    {
        try {
            $customerId = CustomerId::fromString($id);
        } catch (InvalidId) {
            return $this->notFound();
        }

        $customer = $this->customers->byIdInOrganization(
            $customerId,
            $this->currentTenant->organizationId(),
        );

        if (null === $customer) {
            return $this->notFound();
        }

        $contacts = array_map(
            static fn (CustomerContact $contact): array => [
                'id' => (string) $contact->id(),
                'name' => $contact->name(),
                'email' => $contact->email()->value(),
                'phone' => $contact->phone()?->value(),
            ],
            $customer->contacts(),
        );

        return new JsonResponse([
            'id' => (string) $customer->id(),
            'name' => $customer->name(),
            'vatId' => $customer->vatId(),
            'contacts' => $contacts,
        ]);
    }

    private function notFound(): JsonResponse
    {
        return new JsonResponse(
            ['error' => 'Not found.'],
            JsonResponse::HTTP_NOT_FOUND,
        );
    }
}
