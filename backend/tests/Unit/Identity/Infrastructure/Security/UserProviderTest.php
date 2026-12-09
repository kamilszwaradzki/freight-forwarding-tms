<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Infrastructure\Security;

use App\Identity\Domain\Repository\UserRepository;
use App\Identity\Infrastructure\Security\UserProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

final class UserProviderTest extends TestCase
{
    public function testLoadUserByIdentifierThrowsExceptionForMalformedEmail(): void
    {
        $repository = $this->createStub(UserRepository::class);
        $provider = new UserProvider($repository);

        $this->expectException(UserNotFoundException::class);

        $provider->loadUserByIdentifier('abc');
    }

    public function testLoadUserByIdentifierThrowsExceptionWhenUserDoesNotExist(): void
    {
        $repository = $this->createStub(UserRepository::class);
        $repository
            ->method('byEmail')
            ->willReturn(null);

        $provider = new UserProvider($repository);

        $this->expectException(UserNotFoundException::class);

        $provider->loadUserByIdentifier('unknown@example.com');
    }
}
