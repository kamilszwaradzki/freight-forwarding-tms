<?php

declare(strict_types=1);

namespace App\Customers\UI\Http;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreateCustomerRequest
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 255)]
        public string $name,

        #[Assert\Length(max: 20)]
        public ?string $vatId = null,
    ) {
    }
}
