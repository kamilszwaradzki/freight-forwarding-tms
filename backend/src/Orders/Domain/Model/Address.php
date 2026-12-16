<?php

declare(strict_types=1);

namespace App\Orders\Domain\Model;

final readonly class Address
{
    private ?string $street;
    private string $postalCode;
    private string $city;
    private string $countryCode;

    public function __construct(?string $street, string $postalCode, string $city, string $countryCode)
    {
        $street = $this->normalize($street ?? '');
        if (mb_strlen($street) > 255) {
            throw new InvalidAddress('Street must have maximum 255 characters.');
        }
        $this->street = ('' === $street) ? null : $street;

        $postalCode = strtoupper($this->normalize($postalCode));
        if (1 !== preg_match('/^[A-Z0-9][A-Z0-9 -]{1,9}$/', $postalCode)) {
            throw new InvalidAddress('Invalid post code.');
        }
        $this->postalCode = $postalCode;

        $city = $this->normalize($city);
        if ('' === $city) {
            throw new InvalidAddress('Invalid city.');
        }
        if (mb_strlen($city) > 255) {
            throw new InvalidAddress('City must have maximum 255 characters.');
        }
        $this->city = $city;

        $countryCode = strtoupper($this->normalize($countryCode));
        if (1 !== preg_match('/^[A-Z]{2}$/', $countryCode)) {
            throw new InvalidAddress('Invalid country code.');
        }
        $this->countryCode = $countryCode;
    }

    public function street(): ?string
    {
        return $this->street;
    }

    public function postalCode(): string
    {
        return $this->postalCode;
    }

    public function city(): string
    {
        return $this->city;
    }

    public function countryCode(): string
    {
        return $this->countryCode;
    }

    private function normalize(string $value): string
    {
        return trim($value);
    }
}
