<?php

declare(strict_types=1);

namespace App\Customers\UI\Http;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CustomerRequest
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 255)]
        public string $name,

        #[Assert\Length(max: 20)]
        private ?string $vatId = null,
    ) {
    }

    public function vatId(): ?string
    {
        $vatId = trim($this->vatId ?? '');

        return '' === $vatId ? null : $vatId;
    }
}
