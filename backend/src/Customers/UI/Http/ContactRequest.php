<?php

declare(strict_types=1);

namespace App\Customers\UI\Http;

use App\Shared\Domain\Model\Email;
use App\Shared\Domain\Model\InvalidEmail;
use App\Shared\Domain\Model\PhoneNumber;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final readonly class ContactRequest
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 255)]
        public string $name,

        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 254)]
        public string $email,

        #[Assert\Length(max: 32)]
        #[Assert\Regex(pattern: PhoneNumber::PATTERN)]
        public ?string $phone,
    ) {
    }

    public function email(): Email
    {
        $email = new Email(trim($this->email));

        return $email;
    }

    public function phone(): ?PhoneNumber
    {
        $phone = trim($this->phone ?? '');

        if ('' === $phone) {
            return null;
        }

        return new PhoneNumber($phone);
    }

    #[Assert\Callback]
    public function validateEmail(ExecutionContextInterface $context): void
    {
        if ('' === trim($this->email)) {
            return;
        }
        try {
            new Email($this->email);
        } catch (InvalidEmail) {
            $context->buildViolation('Invalid email address.')->atPath('email')->addViolation();
        }
    }
}
