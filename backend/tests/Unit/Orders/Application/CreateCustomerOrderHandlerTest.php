<?php

declare(strict_types=1);

namespace App\Tests\Unit\Orders\Application;

use App\Orders\Application\CreateCustomerOrder;
use App\Orders\Application\CreateCustomerOrderHandler;
use App\Orders\Application\CustomerDirectory;
use App\Orders\Application\UnknownCustomer;
use App\Orders\Domain\Model\Address;
use App\Orders\Domain\Model\Cargo;
use App\Orders\Domain\Model\CustomerOrder;
use App\Orders\Domain\Model\PackagingType;
use App\Orders\Domain\Model\Stop;
use App\Orders\Domain\Model\StopType;
use App\Orders\Domain\Model\TimeWindow;
use App\Orders\Domain\Repository\CustomerOrderRepository;
use App\Shared\Application\Tenant\CurrentTenant;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\CustomerOrderId;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\TrailerType;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class CreateCustomerOrderHandlerTest extends TestCase
{
    public function testCreatesOrderInCurrentOrganization(): void
    {
        $organizationId = OrganizationId::generate();
        $command = $this->command();

        $customers = $this->createMock(CustomerDirectory::class);
        $customers
            ->expects(self::once())
            ->method('existsInOrganization')
            ->with(self::identicalTo($command->customerId()), self::identicalTo($organizationId))
            ->willReturn(true);

        $orders = $this->createMock(CustomerOrderRepository::class);
        $orders
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(static function (CustomerOrder $order) use ($command, $organizationId): bool {
                self::assertTrue($order->id()->equals($command->id()));
                self::assertTrue($order->organizationId()->equals($organizationId));
                self::assertTrue($order->customerId()->equals($command->customerId()));
                self::assertSame(TrailerType::Tilt, $order->trailerType());
                self::assertSame('PO-2026/123', $order->customerReference());
                self::assertCount(2, $order->stops());
                self::assertCount(1, $order->cargo());

                return true;
            }));

        $handler = new CreateCustomerOrderHandler($customers, $orders, $this->tenant($organizationId));

        $handler($command);
    }

    public function testRejectsCustomerOutsideCurrentOrganization(): void
    {
        $organizationId = OrganizationId::generate();
        $command = $this->command();

        $customers = $this->createMock(CustomerDirectory::class);
        $customers
            ->expects(self::once())
            ->method('existsInOrganization')
            ->with(self::identicalTo($command->customerId()), self::identicalTo($organizationId))
            ->willReturn(false);

        $orders = $this->createMock(CustomerOrderRepository::class);
        $orders->expects(self::never())->method('save');

        $handler = new CreateCustomerOrderHandler($customers, $orders, $this->tenant($organizationId));

        $this->expectException(UnknownCustomer::class);
        $this->expectExceptionMessage('Unknown customer.');

        $handler($command);
    }

    private function tenant(OrganizationId $organizationId): CurrentTenant
    {
        $tenant = $this->createStub(CurrentTenant::class);
        $tenant->method('organizationId')->willReturn($organizationId);

        return $tenant;
    }

    private function command(): CreateCustomerOrder
    {
        return new CreateCustomerOrder(
            CustomerOrderId::generate(),
            CustomerId::generate(),
            TrailerType::Tilt,
            [
                new Stop(
                    StopType::Loading,
                    new Address(null, '02-305', 'Warszawa', 'PL'),
                    new TimeWindow(new DateTimeImmutable('2026-12-15 07:00Z'), new DateTimeImmutable('2026-12-15 11:00Z')),
                ),
                new Stop(
                    StopType::Unloading,
                    new Address(null, '10115', 'Berlin', 'DE'),
                    new TimeWindow(new DateTimeImmutable('2026-12-16 07:00Z'), new DateTimeImmutable('2026-12-16 15:00Z')),
                ),
            ],
            [new Cargo(PackagingType::EurPallet, 18, 9600, null)],
            'PO-2026/123',
        );
    }
}
