<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Type;

use App\Shared\Domain\Model\PhoneNumber;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\StringType;
use Override;

final class PhoneNumberType extends StringType
{
    #[Override]
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?PhoneNumber
    {
        switch (\gettype($value)) {
            case 'string':
                return new PhoneNumber($value);
            case 'NULL':
                return null;
            default:
                throw ValueNotConvertible::new($value, self::class);
        }
    }

    #[Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        switch (\gettype($value)) {
            case 'object':
                if ($value instanceof PhoneNumber) {
                    return $value->value();
                }
                throw InvalidType::new($value, self::class, ['null', PhoneNumber::class]);
            case 'NULL':
                return null;
            default:
                throw InvalidType::new($value, self::class, ['null', PhoneNumber::class]);
        }
    }
}
