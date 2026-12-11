<?php

declare(strict_types=1);

namespace App\Tests\Unit\Customers\Application;

use App\Customers\Application\CustomerNotFound;
use App\Customers\Application\UpdateCustomer;
use App\Customers\Application\UpdateCustomerHandler;
use App\Customers\Domain\Model\Customer;
use App\Customers\Domain\Repository\CustomerRepository;
use App\Shared\Application\Tenant\CurrentTenant;
use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\OrganizationId;
use PHPUnit\Framework\TestCase;

final class UpdateCustomerHandlerTest extends TestCase
{
    public function testUpdatesCustomerAndSavesIt(): void
    {
        $customerId = CustomerId::generate();
        $organizationId = OrganizationId::generate();

        $customer = new Customer(
            $customerId,
            $organizationId,
            'Old name',
            '1234567890',
        );

        $repository = $this->createMock(CustomerRepository::class);

        $currentTenant = $this->createStub(CurrentTenant::class);
        $currentTenant
            ->method('organizationId')
            ->willReturn($organizationId);

        $repository
            ->expects(self::once())
            ->method('byIdInOrganization')
            ->with(
                self::identicalTo($customerId),
                self::identicalTo($organizationId),
            )
            ->willReturn($customer);

        $repository
            ->expects(self::once())
            ->method('save')
            ->with(self::identicalTo($customer));

        $handler = new UpdateCustomerHandler($repository, $currentTenant);

        $handler(new UpdateCustomer(
            $customerId,
            'New name',
            null,
        ));

        self::assertSame('New name', $customer->name());
        self::assertNull($customer->vatId());
    }

    public function testThrowsCustomerNotFoundWhenCustomerDoesNotExist(): void
    {
        $customerId = CustomerId::generate();
        $organizationId = OrganizationId::generate();

        $repository = $this->createMock(CustomerRepository::class);

        $currentTenant = $this->createStub(CurrentTenant::class);
        $currentTenant
            ->method('organizationId')
            ->willReturn($organizationId);

        $repository
            ->expects(self::once())
            ->method('byIdInOrganization')
            ->with(
                self::identicalTo($customerId),
                self::identicalTo($organizationId),
            )
            ->willReturn(null);

        $repository
            ->expects(self::never())
            ->method('save');

        $handler = new UpdateCustomerHandler($repository, $currentTenant);

        $this->expectException(CustomerNotFound::class);

        $handler(new UpdateCustomer(
            $customerId,
            'New name',
            null,
        ));
    }
}
