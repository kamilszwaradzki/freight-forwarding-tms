<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain\Model;

use App\Shared\Domain\Model\InvalidPhoneNumber;
use App\Shared\Domain\Model\PhoneNumber;
use PHPUnit\Framework\TestCase;

final class PhoneNumberTest extends TestCase
{
    public function testPhoneNumberIsInvalid(): void
    {
        $this->expectException(InvalidPhoneNumber::class);

        new PhoneNumber('123');
    }

    public function testPhoneNumberExceededCharacterLimit(): void
    {
        $this->expectException(InvalidPhoneNumber::class);

        new PhoneNumber('+48 '.str_repeat('1-', 15));
    }

    public function testPhoneNumberNormalize(): void
    {
        $phoneNumber = new PhoneNumber(' +48123456789 ');
        self::assertTrue($phoneNumber->equals(new PhoneNumber('+48123456789')));

        $otherPhoneNumber = new PhoneNumber(' +48 (12) 345-67-89 ');
        self::assertTrue($otherPhoneNumber->equals(new PhoneNumber('+48 (12) 345-67-89')));
    }
}
