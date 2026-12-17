<?php

declare(strict_types=1);

namespace App\Orders\Domain\Model;

use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\CustomerOrderId;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\TrailerType;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

final class CustomerOrder
{
    /** @var Collection<int, RouteStop> */
    private Collection $stops;

    /** @var Collection<int, CargoItem> */
    private Collection $cargos;

    private ?string $customerReference;

    /**
     * @param list<Stop>  $stops
     * @param list<Cargo> $cargos
     * */
    public function __construct(private CustomerOrderId $id, private OrganizationId $organizationId, private CustomerId $customerId, private TrailerType $trailerType, array $stops, array $cargos, ?string $customerReference)
    {
        $this->stops = new ArrayCollection();
        $this->cargos = new ArrayCollection();

        $this->replaceRoute($stops);
        $this->replaceCargo($cargos);

        $this->changeCustomerReference($customerReference);
    }

    public function id(): CustomerOrderId
    {
        return $this->id;
    }

    public function organizationId(): OrganizationId
    {
        return $this->organizationId;
    }

    public function customerId(): CustomerId
    {
        return $this->customerId;
    }

    public function trailerType(): TrailerType
    {
        return $this->trailerType;
    }

    public function customerReference(): ?string
    {
        return $this->customerReference;
    }

    /** @return list<RouteStop> */
    public function stops(): array
    {
        return $this->stops->getValues();
    }

    /** @return list<CargoItem> */
    public function cargo(): array
    {
        return $this->cargos->getValues();
    }

    /**
     * @param list<Stop> $routeStops
     */
    public function replaceRoute(array $routeStops): void
    {
        $this->assertValidRoute($routeStops);

        $this->stops->clear();

        foreach ($routeStops as $i => $stop) {
            $this->stops->add(new RouteStop(RouteStopId::generate(), $this, $i + 1, $stop));
        }
    }

    /**
     * @param list<Stop> $routeStops
     */
    private function assertValidRoute(array $routeStops): void
    {
        if (\count($routeStops) < 2) {
            throw new InvalidRoute('Route must have at least two stops.');
        }
        if (StopType::Loading !== $routeStops[0]->stopType()) {
            throw new InvalidRoute('Route must start with a loading stop.');
        }
        if (StopType::Unloading !== $routeStops[array_key_last($routeStops)]->stopType()) {
            throw new InvalidRoute('Route must end with an unloading stop.');
        }
        for ($i = 0; $i < \count($routeStops) - 1; ++$i) {
            if ($routeStops[$i + 1]->timeWindow()->to() <= $routeStops[$i]->timeWindow()->from()) {
                throw new InvalidRoute(\sprintf('Time window of stop %d must not end before stop %d starts.', $i + 2, $i + 1));
            }
        }
    }

    /**
     * @param list<Cargo> $cargoItems
     */
    public function replaceCargo(array $cargoItems): void
    {
        if ([] === $cargoItems) {
            throw new InvalidCargo('Order must have at least one cargo item.');
        }

        $this->cargos->clear();

        foreach ($cargoItems as $cargo) {
            $this->cargos->add(new CargoItem(CargoItemId::generate(), $this, $cargo));
        }
    }

    public function changeTrailerType(TrailerType $newTrailerType): void
    {
        $this->trailerType = $newTrailerType;
    }

    public function changeCustomerReference(?string $newCustomerReference): void
    {
        if (isset($newCustomerReference)) {
            $newCustomerReference = trim($newCustomerReference);
            if (mb_strlen($newCustomerReference) > 50) {
                throw new InvalidCustomerReference('Customer reference must have at most 50 characters.');
            }

            if ('' !== $newCustomerReference) {
                $this->customerReference = $newCustomerReference;
            } else {
                $this->customerReference = null;
            }
        } else {
            $this->customerReference = null;
        }
    }
}
