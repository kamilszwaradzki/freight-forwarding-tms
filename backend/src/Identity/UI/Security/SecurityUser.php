<?php

declare(strict_types=1);

namespace App\Identity\UI\Security;

use App\Identity\Domain\Model\User;
use Deprecated;
use Override;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class SecurityUser implements UserInterface, PasswordAuthenticatedUserInterface
{
    /** @param non-empty-string $email */
    public function __construct(
        private readonly string $id,
        private readonly string $organizationId,
        private readonly string $email,
        private readonly string $role,
        private readonly string $passwordHash,
    ) {
    }

    public function id(): string
    {
        return $this->id;
    }

    public function organizationId(): string
    {
        return $this->organizationId;
    }

    public function role(): string
    {
        return $this->role;
    }

    public static function fromUser(User $user): self
    {
        return new self(
            (string) $user->id(),
            (string) $user->organizationId(),
            $user->email()->value(),
            $user->role()->value,
            $user->passwordHash(),
        );
    }

    /** @return non-empty-string */
    #[Override]
    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    #[Override]
    public function getRoles(): array
    {
        return ['ROLE_'.strtoupper($this->role)];
    }

    #[Override]
    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    #[Override]
    #[Deprecated]
    public function eraseCredentials(): void
    {
    }
}
