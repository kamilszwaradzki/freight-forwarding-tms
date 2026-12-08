<?php

declare(strict_types=1);

namespace App\Shared\Domain\Model;

final readonly class Email
{
    private string $email;

    public function __construct(string $email)
    {
        $email = $this->normalize($email);
        if (false === filter_var($email, \FILTER_VALIDATE_EMAIL)) {
            throw new InvalidEmail('Invalid email address.');
        }
        $this->email = $email;
    }

    public function email(): string
    {
        return $this->email;
    }

    private function normalize(string $value): string
    {
        return strtolower(trim($value));
    }
}
