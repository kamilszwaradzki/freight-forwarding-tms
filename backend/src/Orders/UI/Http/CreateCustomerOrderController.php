<?php

declare(strict_types=1);

namespace App\Orders\UI\Http;

use App\Orders\Application\CreateCustomerOrder;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\CustomerOrderId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_FORWARDER')]
final readonly class CreateCustomerOrderController
{
    public function __construct(
        private MessageBusInterface $commandBus,
    ) {
    }

    #[Route('/orders', name: 'orders_create', methods: ['POST'])]
    public function __invoke(
        #[MapRequestPayload] CustomerOrderRequest $request,
    ): JsonResponse {
        $id = CustomerOrderId::generate();

        $this->commandBus->dispatch(new CreateCustomerOrder(
            $id,
            CustomerId::fromString($request->customerId),
            $request->trailerType,
            $request->stops(),
            $request->cargo(),
            $request->customerReference,
        ));

        return new JsonResponse(
            ['id' => (string) $id],
            JsonResponse::HTTP_CREATED,
            ['Location' => '/api/orders/'.$id],
        );
    }
}
