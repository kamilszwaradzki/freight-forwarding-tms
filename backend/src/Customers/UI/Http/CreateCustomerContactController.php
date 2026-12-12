<?php

declare(strict_types=1);

namespace App\Customers\UI\Http;

use App\Customers\Application\AddContact;
use App\Customers\Application\CustomerNotFound;
use App\Customers\Domain\Model\CustomerContactId;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\InvalidId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_FORWARDER')]
final readonly class CreateCustomerContactController
{
    public function __construct(
        private MessageBusInterface $commandBus,
    ) {
    }

    #[Route('/customers/{id}/contacts', name: 'customer_contacts_create', methods: ['POST'])]
    public function __invoke(
        string $id,
        #[MapRequestPayload] ContactRequest $request,
    ): JsonResponse {
        try {
            $customerId = CustomerId::fromString($id);
        } catch (InvalidId) {
            return $this->notFound();
        }

        $contactId = CustomerContactId::generate();

        try {
            $this->commandBus->dispatch(new AddContact(
                $contactId,
                $customerId,
                $request->name,
                $request->email(),
                $request->phone(),
            ));
        } catch (HandlerFailedException $exception) {
            if ([] !== $exception->getWrappedExceptions(CustomerNotFound::class)) {
                return $this->notFound();
            }

            throw $exception;
        }

        return new JsonResponse(
            ['id' => (string) $contactId],
            JsonResponse::HTTP_CREATED,
            ['Location' => '/api/customers/'.$customerId],
        );
    }

    private function notFound(): JsonResponse
    {
        return new JsonResponse(
            ['error' => 'Not found.'],
            JsonResponse::HTTP_NOT_FOUND,
        );
    }
}
