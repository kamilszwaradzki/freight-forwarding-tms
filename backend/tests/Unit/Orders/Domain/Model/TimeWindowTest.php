<?php

declare(strict_types=1);

namespace App\Tests\Unit\Orders\Domain\Model;

use App\Orders\Domain\Model\InvalidTimeWindow;
use App\Orders\Domain\Model\TimeWindow;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TimeWindowTest extends TestCase
{
    public function testKeepsBothBoundaries(): void
    {
        $window = new TimeWindow(
            new DateTimeImmutable('2026-12-15 08:00:00+00:00'),
            new DateTimeImmutable('2026-12-15 12:00:00+00:00'),
        );

        self::assertSame('2026-12-15 08:00', $window->from()->format('Y-m-d H:i'));
        self::assertSame('2026-12-15 12:00', $window->to()->format('Y-m-d H:i'));
    }

    public function testConvertsToUtc(): void
    {
        $warsaw = new DateTimeZone('Europe/Warsaw');

        $window = new TimeWindow(
            new DateTimeImmutable('2026-12-15 08:00', $warsaw),
            new DateTimeImmutable('2026-12-15 12:00', $warsaw),
        );

        self::assertSame('2026-12-15 07:00', $window->from()->format('Y-m-d H:i'));
        self::assertSame('2026-12-15 11:00', $window->to()->format('Y-m-d H:i'));
        self::assertSame('UTC', $window->from()->getTimezone()->getName());
        self::assertSame('UTC', $window->to()->getTimezone()->getName());
    }

    public function testComparesInstantsAcrossTimeZones(): void
    {
        $window = new TimeWindow(
            new DateTimeImmutable('2026-12-15 08:00:00+01:00'),
            new DateTimeImmutable('2026-12-15 07:30:00+00:00'),
        );

        self::assertSame('07:00', $window->from()->format('H:i'));
        self::assertSame('07:30', $window->to()->format('H:i'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidWindows(): iterable
    {
        yield 'from equals to' => ['2026-12-15 08:00:00+00:00', '2026-12-15 08:00:00+00:00'];
        yield 'from after to' => ['2026-12-15 12:00:00+00:00', '2026-12-15 08:00:00+00:00'];
        yield 'to earlier in another time zone' => ['2026-12-15 08:00:00+01:00', '2026-12-15 06:30:00+00:00'];
    }

    #[DataProvider('invalidWindows')]
    public function testRejectsInvalidWindow(string $from, string $to): void
    {
        $this->expectException(InvalidTimeWindow::class);

        new TimeWindow(new DateTimeImmutable($from), new DateTimeImmutable($to));
    }
}
