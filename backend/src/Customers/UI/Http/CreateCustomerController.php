<?php

declare(strict_types=1);

namespace App\Customers\UI\Http;

use App\Customers\Application\CreateCustomer;
use App\Shared\Domain\Model\CustomerId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_FORWARDER')]
final readonly class CreateCustomerController
{
    public function __construct(
        private MessageBusInterface $commandBus,
    ) {
    }

    #[Route('/customers', name: 'customers_create', methods: ['POST'])]
    public function __invoke(
        #[MapRequestPayload] CreateCustomerRequest $request,
    ): JsonResponse {
        $id = CustomerId::generate();

        $this->commandBus->dispatch(
            new CreateCustomer(
                $id,
                $request->name,
                '' === trim($request->vatId ?? '') ? null : trim($request->vatId),
            ),
        );

        return new JsonResponse(
            ['id' => (string) $id],
            JsonResponse::HTTP_CREATED,
            [
                'Location' => '/api/customers/'.$id,
            ],
        );
    }
}
