<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain\Model;

use App\Shared\Domain\Model\Currency;
use App\Shared\Domain\Model\CurrencyMismatch;
use App\Shared\Domain\Model\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testMoneyIsTheSame(): void
    {
        $m = new Money(new \BcMath\Number('12.0'), Currency::EUR);
        $m2 = new Money(new \BcMath\Number('12.0'), Currency::EUR);
        self::assertTrue($m->equals($m2));
    }

    public function testSubtractMoney(): void
    {
        $m = new Money(new \BcMath\Number('2000'), Currency::EUR);
        $m = $m->sub(new Money(new \BcMath\Number('1550'), Currency::EUR));
        $m = $m->sub(new Money(new \BcMath\Number('100'), Currency::EUR));
        self::assertSame('350.00', $m->amount()->value);
        self::assertSame(Currency::EUR, $m->currency());
    }

    public function testNotEqualsCurrency(): void
    {
        $this->expectException(CurrencyMismatch::class);

        $m = new Money(new \BcMath\Number('2000'), Currency::EUR);
        $m->sub(new Money(new \BcMath\Number('1550'), Currency::PLN));
    }

    public function testAmountIsRoundedToTwoDecimals(): void
    {
        $m = new Money(new \BcMath\Number('1550.000'), Currency::EUR);
        $m2 = new Money(new \BcMath\Number('10.005'), Currency::EUR);
        self::assertSame('1550.00', $m->amount()->value);
        self::assertSame('10.01', $m2->amount()->value);
    }

    public function testMargin(): void
    {
        $m = new Money(new \BcMath\Number('1234.56'), Currency::EUR);
        $m = $m->add(new Money((new \BcMath\Number('1234.56'))->mul('0.175'), Currency::EUR));
        self::assertSame('1450.61', $m->amount()->value);
    }
}
