<?php

declare(strict_types=1);

namespace App\Customers\UI\Http;

use App\Customers\Application\CustomerNotFound;
use App\Customers\Application\RemoveContact;
use App\Customers\Domain\Model\ContactNotFound;
use App\Customers\Domain\Model\CustomerContactId;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\InvalidId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_FORWARDER')]
final readonly class DeleteCustomerContactController
{
    public function __construct(
        private MessageBusInterface $commandBus,
    ) {
    }

    #[Route('/customers/{id}/contacts/{contactId}', name: 'customer_contacts_delete', methods: ['DELETE'])]
    public function __invoke(string $id, string $contactId): Response|JsonResponse
    {
        try {
            $customerId = CustomerId::fromString($id);
            $contactId = CustomerContactId::fromString($contactId);
        } catch (InvalidId) {
            return $this->notFound();
        }

        try {
            $this->commandBus->dispatch(new RemoveContact(
                $customerId,
                $contactId,
            ));
        } catch (HandlerFailedException $exception) {
            if (
                [] !== $exception->getWrappedExceptions(CustomerNotFound::class)
                || [] !== $exception->getWrappedExceptions(ContactNotFound::class)
            ) {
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
            JsonResponse::HTTP_NOT_FOUND,
        );
    }
}
