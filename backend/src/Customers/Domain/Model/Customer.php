<?php

declare(strict_types=1);

namespace App\Customers\Domain\Model;

use App\Shared\Domain\Model\CustomerId;
use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\InvalidName;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\PhoneNumber;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

final class Customer
{
    private string $name;

    /** @var Collection<int, CustomerContact> */
    private Collection $contacts;

    public function __construct(private CustomerId $id, private OrganizationId $organizationId, string $name, private ?string $vatId)
    {
        $name = $this->normalize($name);
        if ('' === $name) {
            throw new InvalidName('Customer name should not be empty.');
        }
        $this->name = $name;
        $this->contacts = new ArrayCollection();
    }

    public function id(): CustomerId
    {
        return $this->id;
    }

    public function organizationId(): OrganizationId
    {
        return $this->organizationId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function vatId(): ?string
    {
        return $this->vatId;
    }

    /** @return array<CustomerContact> */
    public function contacts(): array
    {
        return $this->contacts->getValues();
    }

    public function rename(string $name): void
    {
        $name = $this->normalize($name);
        if ('' === $name) {
            throw new InvalidName('Customer name should not be empty.');
        }

        $this->name = $name;
    }

    public function changeVatId(?string $vatId): void
    {
        $this->vatId = $vatId;
    }

    public function addContact(CustomerContactId $id, string $name, Email $email, ?PhoneNumber $phone): void
    {
        $this->contacts->add(new CustomerContact($id, $this, $name, $email, $phone));
    }

    public function removeContact(CustomerContactId $id): void
    {
        $foundCont = $this->contacts->findFirst(static fn (int $key, CustomerContact $contact): bool => $contact->id()->equals($id));
        if (null === $foundCont) {
            throw new ContactNotFound();
        }
        $this->contacts->removeElement($foundCont);
    }

    private function normalize(string $value): string
    {
        return trim($value);
    }
}
