<?php

declare(strict_types=1);

namespace App\Tests\Unit\Orders\Domain\Model;

use App\Orders\Domain\Model\Address;
use App\Orders\Domain\Model\Cargo;
use App\Orders\Domain\Model\CustomerOrder;
use App\Orders\Domain\Model\InvalidCargo;
use App\Orders\Domain\Model\InvalidCustomerReference;
use App\Orders\Domain\Model\InvalidRoute;
use App\Orders\Domain\Model\PackagingType;
use App\Orders\Domain\Model\RouteStop;
use App\Orders\Domain\Model\Stop;
use App\Orders\Domain\Model\StopType;
use App\Orders\Domain\Model\TimeWindow;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\CustomerOrderId;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\TrailerType;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CustomerOrderTest extends TestCase
{
    public function testCreatesDemoOrder(): void
    {
        $id = CustomerOrderId::generate();
        $organizationId = OrganizationId::generate();
        $customerId = CustomerId::generate();

        $order = new CustomerOrder(
            $id,
            $organizationId,
            $customerId,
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
            null,
        );

        self::assertTrue($order->id()->equals($id));
        self::assertTrue($order->organizationId()->equals($organizationId));
        self::assertTrue($order->customerId()->equals($customerId));
        self::assertSame(TrailerType::Tilt, $order->trailerType());
        self::assertNull($order->customerReference());

        $stops = $order->stops();

        self::assertCount(2, $stops);
        self::assertSame(1, $stops[0]->position());
        self::assertSame(StopType::Loading, $stops[0]->stop()->stopType());
        self::assertSame('Warszawa', $stops[0]->stop()->address()->city());
        self::assertSame(2, $stops[1]->position());
        self::assertSame(StopType::Unloading, $stops[1]->stop()->stopType());
        self::assertSame('Berlin', $stops[1]->stop()->address()->city());

        $cargo = $order->cargo();

        self::assertCount(1, $cargo);
        self::assertSame(18, $cargo[0]->cargo()->quantity());
        self::assertSame(9600, $cargo[0]->cargo()->weightKg());
    }

    public function testAcceptsMultiStopRoute(): void
    {
        $order = $this->order([
            $this->stop(StopType::Loading, '2026-12-15 07:00Z', '2026-12-15 09:00Z'),
            $this->stop(StopType::Loading, '2026-12-15 10:00Z', '2026-12-15 12:00Z'),
            $this->stop(StopType::Unloading, '2026-12-16 07:00Z', '2026-12-16 15:00Z'),
        ]);

        self::assertSame(
            [1, 2, 3],
            array_map(static fn (RouteStop $stop): int => $stop->position(), $order->stops()),
        );
    }

    public function testAcceptsOverlappingWindows(): void
    {
        $order = $this->order([
            $this->stop(StopType::Loading, '2026-12-15 08:00Z', '2026-12-15 12:00Z'),
            $this->stop(StopType::Unloading, '2026-12-15 10:00Z', '2026-12-15 14:00Z'),
        ]);

        self::assertCount(2, $order->stops());
    }

    /**
     * @return iterable<string, array{list<array{StopType, string, string}>}>
     */
    public static function invalidRoutes(): iterable
    {
        yield 'no stops' => [[]];
        yield 'single stop' => [[
            [StopType::Loading, '2026-12-15 08:00Z', '2026-12-15 12:00Z'],
        ]];
        yield 'starts with unloading' => [[
            [StopType::Unloading, '2026-12-15 08:00Z', '2026-12-15 12:00Z'],
            [StopType::Unloading, '2026-12-16 08:00Z', '2026-12-16 12:00Z'],
        ]];
        yield 'ends with loading' => [[
            [StopType::Loading, '2026-12-15 08:00Z', '2026-12-15 12:00Z'],
            [StopType::Loading, '2026-12-16 08:00Z', '2026-12-16 12:00Z'],
        ]];
        yield 'next window ends before previous starts' => [[
            [StopType::Loading, '2026-12-16 08:00Z', '2026-12-16 12:00Z'],
            [StopType::Unloading, '2026-12-15 08:00Z', '2026-12-15 12:00Z'],
        ]];
        yield 'next window ends exactly when previous starts' => [[
            [StopType::Loading, '2026-12-15 12:00Z', '2026-12-15 14:00Z'],
            [StopType::Unloading, '2026-12-15 10:00Z', '2026-12-15 12:00Z'],
        ]];
        yield 'middle stop goes back in time' => [[
            [StopType::Loading, '2026-12-15 08:00Z', '2026-12-15 12:00Z'],
            [StopType::Loading, '2026-12-16 08:00Z', '2026-12-16 12:00Z'],
            [StopType::Unloading, '2026-12-15 13:00Z', '2026-12-15 15:00Z'],
        ]];
    }

    /**
     * @param list<array{StopType, string, string}> $stops
     */
    #[DataProvider('invalidRoutes')]
    public function testRejectsInvalidRoute(array $stops): void
    {
        $this->expectException(InvalidRoute::class);

        $this->order(array_map(
            fn (array $stop): Stop => $this->stop(...$stop),
            $stops,
        ));
    }

    public function testRejectsEmptyCargo(): void
    {
        $this->expectException(InvalidCargo::class);

        new CustomerOrder(
            CustomerOrderId::generate(),
            OrganizationId::generate(),
            CustomerId::generate(),
            TrailerType::Tilt,
            $this->validRoute(),
            [],
            null,
        );
    }

    public function testReplacesRoute(): void
    {
        $order = $this->order($this->validRoute());
        $previousStops = $order->stops();

        $order->replaceRoute([
            $this->stop(StopType::Loading, '2026-12-20 08:00Z', '2026-12-20 12:00Z'),
            $this->stop(StopType::Loading, '2026-12-20 13:00Z', '2026-12-20 15:00Z'),
            $this->stop(StopType::Unloading, '2026-12-21 08:00Z', '2026-12-21 12:00Z'),
        ]);

        $stops = $order->stops();

        self::assertCount(3, $stops);
        self::assertSame([1, 2, 3], array_map(static fn (RouteStop $stop): int => $stop->position(), $stops));
        self::assertFalse($stops[0]->id()->equals($previousStops[0]->id()));
        self::assertSame('2026-12-20 08:00', $stops[0]->stop()->timeWindow()->from()->format('Y-m-d H:i'));
    }

    public function testInvalidRouteReplacementKeepsPreviousRoute(): void
    {
        $order = $this->order($this->validRoute());
        $previousStops = $order->stops();

        try {
            $order->replaceRoute([
                $this->stop(StopType::Unloading, '2026-12-20 08:00Z', '2026-12-20 12:00Z'),
            ]);
            self::fail('Expected InvalidRoute.');
        } catch (InvalidRoute) {
        }

        self::assertSame($previousStops, $order->stops());
    }

    public function testReplacesCargo(): void
    {
        $order = $this->order($this->validRoute());

        $order->replaceCargo([
            new Cargo(PackagingType::Box, 10, 500, null),
            new Cargo(PackagingType::IndustrialPallet, 4, 2000, 'Machine parts'),
        ]);

        $cargo = $order->cargo();

        self::assertCount(2, $cargo);
        self::assertSame(PackagingType::Box, $cargo[0]->cargo()->packagingType());
        self::assertSame('Machine parts', $cargo[1]->cargo()->description());
    }

    public function testInvalidCargoReplacementKeepsPreviousCargo(): void
    {
        $order = $this->order($this->validRoute());
        $previousCargo = $order->cargo();

        try {
            $order->replaceCargo([]);
            self::fail('Expected InvalidCargo.');
        } catch (InvalidCargo) {
        }

        self::assertSame($previousCargo, $order->cargo());
    }

    public function testChangesTrailerType(): void
    {
        $order = $this->order($this->validRoute());

        $order->changeTrailerType(TrailerType::Reefer);

        self::assertSame(TrailerType::Reefer, $order->trailerType());
    }

    public function testNormalizesCustomerReference(): void
    {
        self::assertSame('PO-2026/123', $this->order($this->validRoute(), ' PO-2026/123 ')->customerReference());
        self::assertNull($this->order($this->validRoute(), '   ')->customerReference());
    }

    public function testAcceptsCustomerReferenceAtMaximumLength(): void
    {
        $reference = str_repeat('a', 50);

        self::assertSame($reference, $this->order($this->validRoute(), $reference)->customerReference());
    }

    public function testRejectsTooLongCustomerReference(): void
    {
        $this->expectException(InvalidCustomerReference::class);

        $this->order($this->validRoute(), str_repeat('a', 51));
    }

    public function testChangesCustomerReference(): void
    {
        $order = $this->order($this->validRoute(), 'PO-1');

        $order->changeCustomerReference(' PO-2 ');

        self::assertSame('PO-2', $order->customerReference());
    }

    /**
     * @return iterable<string, array{?string}>
     */
    public static function emptyCustomerReferences(): iterable
    {
        yield 'null' => [null];
        yield 'empty' => [''];
        yield 'blank' => ['   '];
    }

    #[DataProvider('emptyCustomerReferences')]
    public function testClearsCustomerReference(?string $reference): void
    {
        $order = $this->order($this->validRoute(), 'PO-1');

        $order->changeCustomerReference($reference);

        self::assertNull($order->customerReference());
    }

    public function testRejectedCustomerReferenceChangeKeepsPreviousValue(): void
    {
        $order = $this->order($this->validRoute(), 'PO-1');

        try {
            $order->changeCustomerReference(str_repeat('a', 51));
            self::fail('Expected InvalidCustomerReference.');
        } catch (InvalidCustomerReference) {
        }

        self::assertSame('PO-1', $order->customerReference());
    }

    /**
     * @return list<Stop>
     */
    private function validRoute(): array
    {
        return [
            $this->stop(StopType::Loading, '2026-12-15 08:00Z', '2026-12-15 12:00Z'),
            $this->stop(StopType::Unloading, '2026-12-16 08:00Z', '2026-12-16 12:00Z'),
        ];
    }

    private function stop(StopType $type, string $from, string $to): Stop
    {
        return new Stop(
            $type,
            new Address(null, '10115', 'Berlin', 'DE'),
            new TimeWindow(new DateTimeImmutable($from), new DateTimeImmutable($to)),
        );
    }

    /**
     * @param list<Stop> $stops
     */
    private function order(array $stops, ?string $customerReference = null): CustomerOrder
    {
        return new CustomerOrder(
            CustomerOrderId::generate(),
            OrganizationId::generate(),
            CustomerId::generate(),
            TrailerType::Tilt,
            $stops,
            [new Cargo(PackagingType::EurPallet, 18, 9600, null)],
            $customerReference,
        );
    }
}
