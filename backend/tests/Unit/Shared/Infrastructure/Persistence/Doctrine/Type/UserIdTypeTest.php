<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Persistence\Doctrine\Type;

use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\UserId;
use App\Shared\Infrastructure\Persistence\Doctrine\Type\UserIdType;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class UserIdTypeTest extends TestCase
{
    private UserIdType $type;
    private PostgreSQLPlatform $platform;

    protected function setUp(): void
    {
        $this->type = new UserIdType();
        $this->platform = new PostgreSQLPlatform();
    }

    public function testConvertsUserIdToDatabaseValueAndBack(): void
    {
        $userId = UserId::generate();

        $databaseValue = $this->type->convertToDatabaseValue(
            $userId,
            $this->platform,
        );

        $restoredUserId = $this->type->convertToPHPValue(
            $databaseValue,
            $this->platform,
        );

        self::assertIsString($databaseValue);
        self::assertInstanceOf(UserId::class, $restoredUserId);
        self::assertTrue($userId->equals($restoredUserId));
    }

    public function testConvertsNullInBothDirections(): void
    {
        self::assertNull(
            $this->type->convertToDatabaseValue(null, $this->platform),
        );

        self::assertNull(
            $this->type->convertToPHPValue(null, $this->platform),
        );
    }

    public function testThrowsExceptionWhenConvertingInvalidDatabaseValue(): void
    {
        $this->expectException(\Doctrine\DBAL\Types\Exception\ValueNotConvertible::class);

        $this->type->convertToPHPValue(
            123,
            $this->platform,
        );
    }

    #[DataProvider('invalidInputProvider')]
    public function testRejectsInvalidInputTypes(mixed $value): void
    {
        $this->expectException(InvalidType::class);

        $this->type->convertToDatabaseValue(
            $value,
            $this->platform,
        );
    }

    /** @return iterable<string, array{mixed}> */
    public static function invalidInputProvider(): iterable
    {
        yield 'stdClass object' => [new stdClass()];
        yield 'UUID string' => [UserId::generate()->value()->toRfc4122()];
        yield 'integer' => [123];
        yield 'OrganizationId' => [OrganizationId::generate()];
    }
}
