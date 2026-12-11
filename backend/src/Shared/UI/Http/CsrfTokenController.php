<?php

declare(strict_types=1);

namespace App\Shared\UI\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[AsController]
final readonly class CsrfTokenController
{
    public function __construct(
        private CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    #[Route('/csrf-token', name: 'csrf_token', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse([
            'token' => $this->csrfTokenManager->getToken('api')->getValue(),
        ]);
    }
}
