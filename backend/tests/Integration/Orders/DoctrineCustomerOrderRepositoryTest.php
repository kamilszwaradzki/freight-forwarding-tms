<?php

declare(strict_types=1);

namespace App\Tests\Integration\Orders;

use App\Orders\Domain\Model\Address;
use App\Orders\Domain\Model\Cargo;
use App\Orders\Domain\Model\CargoItem;
use App\Orders\Domain\Model\CustomerOrder;
use App\Orders\Domain\Model\PackagingType;
use App\Orders\Domain\Model\RouteStop;
use App\Orders\Domain\Model\Stop;
use App\Orders\Domain\Model\StopType;
use App\Orders\Domain\Model\TimeWindow;
use App\Orders\Infrastructure\Persistence\Doctrine\DoctrineCustomerOrderRepository;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\CustomerOrderId;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\TrailerType;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DoctrineCustomerOrderRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private DoctrineCustomerOrderRepository $orders;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->orders = new DoctrineCustomerOrderRepository($this->entityManager);
    }

    public function testSavesAndLoadsDemoOrder(): void
    {
        $organizationId = OrganizationId::generate();
        $customerId = CustomerId::generate();
        $warsaw = new DateTimeZone('Europe/Warsaw');

        $order = new CustomerOrder(
            CustomerOrderId::generate(),
            $organizationId,
            $customerId,
            TrailerType::Tilt,
            [
                new Stop(
                    StopType::Loading,
                    new Address('ul. Grójecka 1', '02-305', 'Warszawa', 'PL'),
                    new TimeWindow(
                        new DateTimeImmutable('2026-12-15 08:00', $warsaw),
                        new DateTimeImmutable('2026-12-15 12:00', $warsaw),
                    ),
                ),
                new Stop(
                    StopType::Unloading,
                    new Address(null, '10115', 'Berlin', 'DE'),
                    new TimeWindow(
                        new DateTimeImmutable('2026-12-16 08:00', $warsaw),
                        new DateTimeImmutable('2026-12-16 16:00', $warsaw),
                    ),
                ),
            ],
            [new Cargo(PackagingType::EurPallet, 18, 9600, 'Furniture')],
            'PO-2026/123',
        );

        $this->orders->save($order);
        $this->entityManager->clear();

        $found = $this->orders->byIdInOrganization($order->id(), $organizationId);

        self::assertNotNull($found);
        self::assertNotSame($order, $found);
        self::assertTrue($found->id()->equals($order->id()));
        self::assertTrue($found->organizationId()->equals($organizationId));
        self::assertTrue($found->customerId()->equals($customerId));
        self::assertSame(TrailerType::Tilt, $found->trailerType());
        self::assertSame('PO-2026/123', $found->customerReference());

        $stops = $found->stops();

        self::assertCount(2, $stops);

        self::assertSame(1, $stops[0]->position());
        self::assertSame(StopType::Loading, $stops[0]->stop()->stopType());
        self::assertSame('ul. Grójecka 1', $stops[0]->stop()->address()->street());
        self::assertSame('02-305', $stops[0]->stop()->address()->postalCode());
        self::assertSame('Warszawa', $stops[0]->stop()->address()->city());
        self::assertSame('PL', $stops[0]->stop()->address()->countryCode());

        self::assertSame(2, $stops[1]->position());
        self::assertSame(StopType::Unloading, $stops[1]->stop()->stopType());
        self::assertNull($stops[1]->stop()->address()->street());
        self::assertSame('Berlin', $stops[1]->stop()->address()->city());

        $cargo = $found->cargo();

        self::assertCount(1, $cargo);
        self::assertSame(PackagingType::EurPallet, $cargo[0]->cargo()->packagingType());
        self::assertSame(18, $cargo[0]->cargo()->quantity());
        self::assertSame(9600, $cargo[0]->cargo()->weightKg());
        self::assertSame('Furniture', $cargo[0]->cargo()->description());
    }

    public function testTimeWindowKeepsTheSameInstantAfterReload(): void
    {
        $order = $this->order(OrganizationId::generate());
        $original = $order->stops()[0]->stop()->timeWindow();

        $this->orders->save($order);
        $this->entityManager->clear();

        $found = $this->orders->byIdInOrganization($order->id(), $order->organizationId());

        self::assertNotNull($found);

        $loaded = $found->stops()[0]->stop()->timeWindow();

        self::assertSame($original->from()->getTimestamp(), $loaded->from()->getTimestamp());
        self::assertSame($original->to()->getTimestamp(), $loaded->to()->getTimestamp());
    }

    public function testDoesNotFindOrderFromAnotherOrganization(): void
    {
        $order = $this->order(OrganizationId::generate());

        $this->orders->save($order);
        $this->entityManager->clear();

        self::assertNull($this->orders->byIdInOrganization($order->id(), OrganizationId::generate()));
    }

    public function testReplacingRouteRemovesObsoleteStops(): void
    {
        $order = $this->order(OrganizationId::generate(), [
            $this->stop(StopType::Loading, '2026-12-15 08:00Z', '2026-12-15 10:00Z', 'Warszawa'),
            $this->stop(StopType::Loading, '2026-12-15 11:00Z', '2026-12-15 13:00Z', 'Łódź'),
            $this->stop(StopType::Unloading, '2026-12-16 08:00Z', '2026-12-16 12:00Z', 'Berlin'),
        ]);

        $this->orders->save($order);
        $this->entityManager->clear();

        $found = $this->orders->byIdInOrganization($order->id(), $order->organizationId());

        self::assertNotNull($found);

        $found->replaceRoute([
            $this->stop(StopType::Loading, '2026-12-20 08:00Z', '2026-12-20 10:00Z', 'Poznań'),
            $this->stop(StopType::Unloading, '2026-12-21 08:00Z', '2026-12-21 12:00Z', 'Hamburg'),
        ]);

        $this->orders->save($found);
        $this->entityManager->clear();

        $reloaded = $this->orders->byIdInOrganization($order->id(), $order->organizationId());

        self::assertNotNull($reloaded);
        self::assertSame(
            ['Poznań', 'Hamburg'],
            array_map(static fn (RouteStop $stop): string => $stop->stop()->address()->city(), $reloaded->stops()),
        );
        self::assertSame([1, 2], array_map(static fn (RouteStop $stop): int => $stop->position(), $reloaded->stops()));
        self::assertSame(2, $this->entityManager->getRepository(RouteStop::class)->count(['customerOrder' => $order->id()]));
    }

    public function testReplacingCargoRemovesObsoleteItems(): void
    {
        $order = $this->order(OrganizationId::generate());
        $order->replaceCargo([
            new Cargo(PackagingType::EurPallet, 10, 5000, null),
            new Cargo(PackagingType::Box, 20, 400, null),
        ]);

        $this->orders->save($order);
        $this->entityManager->clear();

        $found = $this->orders->byIdInOrganization($order->id(), $order->organizationId());

        self::assertNotNull($found);

        $found->replaceCargo([new Cargo(PackagingType::Loose, 1, 100, 'Spare parts')]);

        $this->orders->save($found);
        $this->entityManager->clear();

        $reloaded = $this->orders->byIdInOrganization($order->id(), $order->organizationId());

        self::assertNotNull($reloaded);
        self::assertSame(
            ['Spare parts'],
            array_map(static fn (CargoItem $item): ?string => $item->cargo()->description(), $reloaded->cargo()),
        );
        self::assertSame(1, $this->entityManager->getRepository(CargoItem::class)->count(['customerOrder' => $order->id()]));
    }

    /**
     * @param list<Stop>|null $stops
     */
    private function order(OrganizationId $organizationId, ?array $stops = null): CustomerOrder
    {
        return new CustomerOrder(
            CustomerOrderId::generate(),
            $organizationId,
            CustomerId::generate(),
            TrailerType::Tilt,
            $stops ?? [
                $this->stop(StopType::Loading, '2026-12-15 08:00+01:00', '2026-12-15 12:00+01:00', 'Warszawa'),
                $this->stop(StopType::Unloading, '2026-12-16 08:00+01:00', '2026-12-16 16:00+01:00', 'Berlin'),
            ],
            [new Cargo(PackagingType::EurPallet, 18, 9600, null)],
            null,
        );
    }

    private function stop(StopType $type, string $from, string $to, string $city): Stop
    {
        return new Stop(
            $type,
            new Address(null, '10115', $city, 'DE'),
            new TimeWindow(new DateTimeImmutable($from), new DateTimeImmutable($to)),
        );
    }
}
