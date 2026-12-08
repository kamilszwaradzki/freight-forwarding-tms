<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain\Model;

use App\Shared\Domain\Model\InvalidId;
use App\Shared\Domain\Model\OrganizationId;
use PHPUnit\Framework\TestCase;

final class OrganizationIdTest extends TestCase
{
    public function testFromStringWorking(): void
    {
        $org = OrganizationId::generate();
        $restored = OrganizationId::fromString($org->value()->toString());
        self::assertTrue($org->equals($restored));
    }

    public function testEqualsWorking(): void
    {
        $org = OrganizationId::generate();
        $org2 = OrganizationId::generate();
        self::assertFalse($org->equals($org2));
    }

    public function testIncorrectString(): void
    {
        $this->expectException(InvalidId::class);
        OrganizationId::fromString('not-a-org-uuid');
    }
}
