<?php

declare(strict_types=1);

namespace App\Orders\UI\Http;

use App\Orders\Domain\Model\CargoItem;
use App\Orders\Domain\Model\RouteStop;
use App\Orders\Domain\Repository\CustomerOrderRepository;
use App\Shared\Application\Tenant\CurrentTenant;
use App\Shared\Domain\Model\CustomerOrderId;
use App\Shared\Domain\Model\InvalidId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final readonly class ShowCustomerOrderController
{
    public function __construct(
        private CustomerOrderRepository $orders,
        private CurrentTenant $currentTenant,
    ) {
    }

    #[Route('/orders/{id}', name: 'orders_show', methods: ['GET'])]
    public function __invoke(string $id): JsonResponse
    {
        try {
            $orderId = CustomerOrderId::fromString($id);
        } catch (InvalidId) {
            return $this->notFound();
        }

        $order = $this->orders->byIdInOrganization($orderId, $this->currentTenant->organizationId());

        if (null === $order) {
            return $this->notFound();
        }

        return new JsonResponse([
            'id' => (string) $order->id(),
            'customerId' => (string) $order->customerId(),
            'trailerType' => $order->trailerType()->value,
            'customerReference' => $order->customerReference(),
            'stops' => array_map(
                static function (RouteStop $routeStop): array {
                    $stop = $routeStop->stop();
                    $address = $stop->address();
                    $window = $stop->timeWindow();

                    return [
                        'id' => (string) $routeStop->id(),
                        'position' => $routeStop->position(),
                        'type' => $stop->stopType()->value,
                        'address' => [
                            'street' => $address->street(),
                            'postalCode' => $address->postalCode(),
                            'city' => $address->city(),
                            'countryCode' => $address->countryCode(),
                        ],
                        'window' => [
                            'from' => $window->from()->format(\DATE_ATOM),
                            'to' => $window->to()->format(\DATE_ATOM),
                        ],
                    ];
                },
                $order->stops(),
            ),
            'cargo' => array_map(
                static function (CargoItem $item): array {
                    $cargo = $item->cargo();

                    return [
                        'id' => (string) $item->id(),
                        'packagingType' => $cargo->packagingType()->value,
                        'quantity' => $cargo->quantity(),
                        'weightKg' => $cargo->weightKg(),
                        'description' => $cargo->description(),
                    ];
                },
                $order->cargo(),
            ),
        ]);
    }

    private function notFound(): JsonResponse
    {
        return new JsonResponse(['error' => 'Not found.'], JsonResponse::HTTP_NOT_FOUND);
    }
}
