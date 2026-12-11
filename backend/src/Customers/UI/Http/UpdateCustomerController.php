<?php

declare(strict_types=1);

namespace App\Customers\UI\Http;

use App\Customers\Application\CustomerNotFound;
use App\Customers\Application\UpdateCustomer;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\InvalidId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_FORWARDER')]
final readonly class UpdateCustomerController
{
    public function __construct(
        private MessageBusInterface $commandBus,
    ) {
    }

    #[Route('/customers/{id}', name: 'customers_update', methods: ['PUT'])]
    public function __invoke(
        string $id,
        #[MapRequestPayload] CustomerRequest $request,
    ): Response {
        try {
            $customerId = CustomerId::fromString($id);
        } catch (InvalidId) {
            return $this->notFound();
        }

        try {
            $this->commandBus->dispatch(new UpdateCustomer(
                $customerId,
                $request->name,
                $request->vatId(),
            ));
        } catch (HandlerFailedException $exception) {
            if ([] !== $exception->getWrappedExceptions(CustomerNotFound::class)) {
                return $this->notFound();
            }

            throw $exception;
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    private function notFound(): JsonResponse
    {
        return new JsonResponse(
            ['error' => 'Not found.'],
            Response::HTTP_NOT_FOUND,
        );
    }
}
