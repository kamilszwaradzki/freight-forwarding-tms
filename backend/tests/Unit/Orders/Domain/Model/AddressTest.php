<?php

declare(strict_types=1);

namespace App\Tests\Unit\Orders\Domain\Model;

use App\Orders\Domain\Model\Address;
use App\Orders\Domain\Model\InvalidAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AddressTest extends TestCase
{
    public function testCreatesPolishAddress(): void
    {
        $address = new Address('ul. Grójecka 1', '02-305', 'Warszawa', 'PL');

        self::assertSame('ul. Grójecka 1', $address->street());
        self::assertSame('02-305', $address->postalCode());
        self::assertSame('Warszawa', $address->city());
        self::assertSame('PL', $address->countryCode());
    }

    public function testCreatesGermanAddressWithoutStreet(): void
    {
        $address = new Address(null, '10115', 'Berlin', 'DE');

        self::assertNull($address->street());
        self::assertSame('10115', $address->postalCode());
        self::assertSame('Berlin', $address->city());
        self::assertSame('DE', $address->countryCode());
    }

    public function testNormalizesInput(): void
    {
        $address = new Address('  ', ' sw1a 1aa ', ' London ', ' gb ');

        self::assertNull($address->street());
        self::assertSame('SW1A 1AA', $address->postalCode());
        self::assertSame('London', $address->city());
        self::assertSame('GB', $address->countryCode());
    }

    public function testAcceptsStreetAtMaximumLength(): void
    {
        $street = str_repeat('a', 255);

        $address = new Address($street, '10115', 'Berlin', 'DE');

        self::assertSame($street, $address->street());
    }

    public function testAcceptsPostalCodeAtMaximumLength(): void
    {
        $address = new Address(null, '1234567890', 'Berlin', 'DE');

        self::assertSame('1234567890', $address->postalCode());
    }

    /**
     * @return iterable<string, array{?string, string, string, string}>
     */
    public static function invalidAddresses(): iterable
    {
        yield 'street too long' => [str_repeat('a', 256), '10115', 'Berlin', 'DE'];
        yield 'empty postal code' => [null, '', 'Berlin', 'DE'];
        yield 'blank postal code' => [null, '   ', 'Berlin', 'DE'];
        yield 'postal code with symbols' => [null, '!!!', 'Berlin', 'DE'];
        yield 'postal code starting with dash' => [null, '-10115', 'Berlin', 'DE'];
        yield 'postal code too long' => [null, '12345678901', 'Berlin', 'DE'];
        yield 'empty city' => [null, '10115', '', 'DE'];
        yield 'city too long' => [null, '10115', str_repeat('a', 256), 'DE'];
        yield 'blank city' => [null, '10115', '   ', 'DE'];
        yield 'three-letter country' => [null, '10115', 'Berlin', 'DEU'];
        yield 'one-letter country' => [null, '10115', 'Berlin', 'D'];
        yield 'country with digit' => [null, '10115', 'Berlin', 'D1'];
        yield 'empty country' => [null, '10115', 'Berlin', ''];
    }

    #[DataProvider('invalidAddresses')]
    public function testRejectsInvalidAddress(?string $street, string $postalCode, string $city, string $countryCode): void
    {
        $this->expectException(InvalidAddress::class);

        new Address($street, $postalCode, $city, $countryCode);
    }
}
