<?php

declare(strict_types=1);

namespace App\Tests\Unit\Orders\Domain\Model;

use App\Orders\Domain\Model\Cargo;
use App\Orders\Domain\Model\InvalidCargo;
use App\Orders\Domain\Model\PackagingType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CargoTest extends TestCase
{
    public function testCreatesCargoWithoutDescription(): void
    {
        $cargo = new Cargo(PackagingType::EurPallet, 18, 9600, null);

        self::assertSame(PackagingType::EurPallet, $cargo->packagingType());
        self::assertSame(18, $cargo->quantity());
        self::assertSame(9600, $cargo->weightKg());
        self::assertNull($cargo->description());
    }

    public function testNormalizesDescription(): void
    {
        self::assertSame('Furniture', new Cargo(PackagingType::EurPallet, 18, 9600, ' Furniture ')->description());
        self::assertNull(new Cargo(PackagingType::EurPallet, 18, 9600, '   ')->description());
    }

    public function testAcceptsMinimalQuantityAndWeight(): void
    {
        $cargo = new Cargo(PackagingType::Box, 1, 1, null);

        self::assertSame(1, $cargo->quantity());
        self::assertSame(1, $cargo->weightKg());
    }

    public function testAcceptsDescriptionAtMaximumLength(): void
    {
        $description = str_repeat('a', 255);

        self::assertSame($description, new Cargo(PackagingType::Loose, 1, 1, $description)->description());
    }

    /**
     * @return iterable<string, array{int, int, ?string}>
     */
    public static function invalidCargo(): iterable
    {
        yield 'zero quantity' => [0, 9600, null];
        yield 'negative quantity' => [-1, 9600, null];
        yield 'zero weight' => [18, 0, null];
        yield 'negative weight' => [18, -1, null];
        yield 'description too long' => [18, 9600, str_repeat('a', 256)];
    }

    #[DataProvider('invalidCargo')]
    public function testRejectsInvalidCargo(int $quantity, int $weightKg, ?string $description): void
    {
        $this->expectException(InvalidCargo::class);

        new Cargo(PackagingType::EurPallet, $quantity, $weightKg, $description);
    }
}
