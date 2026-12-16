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
        if (false === $this->validateRoute($routeStops)) {
            throw new InvalidRoute();
        }

        $this->stops->clear();

        foreach ($routeStops as $i => $stop) {
            $this->stops->add(new RouteStop(RouteStopId::generate(), $this, $i + 1, $stop));
        }
    }

    /**
     * @param list<Stop> $routeStops
     */
    private function validateRoute(array $routeStops): bool
    {
        if (\count($routeStops) < 2) {
            return false;
        }
        if (!(StopType::Loading === $routeStops[0]->stopType() && StopType::Unloading === $routeStops[array_key_last($routeStops)]->stopType())) {
            return false;
        }
        for ($i = 0; $i < \count($routeStops) - 1; ++$i) {
            if ($routeStops[$i + 1]->timeWindow()->to() <= $routeStops[$i]->timeWindow()->from()) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<Cargo> $cargoItems
     */
    public function replaceCargo(array $cargoItems): void
    {
        if (false === $this->validateCargo($cargoItems)) {
            throw new InvalidCargo();
        }

        $this->cargos->clear();

        foreach ($cargoItems as $cargo) {
            $this->cargos->add(new CargoItem(CargoItemId::generate(), $this, $cargo));
        }
    }

    /**
     * @param list<Cargo> $cargoItems
     */
    private function validateCargo(array $cargoItems): bool
    {
        if (\count($cargoItems) < 1) {
            return false;
        }

        return true;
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
                throw new InvalidCustomerReference('Customer reference width should have maximum 50 characters.');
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
