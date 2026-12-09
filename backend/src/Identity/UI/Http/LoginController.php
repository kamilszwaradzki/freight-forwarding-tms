<?php

declare(strict_types=1);

namespace App\Identity\UI\Http;

use App\Identity\UI\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class LoginController extends AbstractController
{
    #[Route('/login', name: 'api_login', methods: ['POST'])]
    public function __invoke(
        #[CurrentUser] ?SecurityUser $user,
    ): JsonResponse {
        if (null === $user) {
            return $this->json(
                ['message' => 'Unauthorized'],
                JsonResponse::HTTP_UNAUTHORIZED
            );
        }

        return $this->json([
            'id' => $user->id(),
            'email' => $user->getUserIdentifier(),
            'role' => $user->role(),
        ]);
    }
}
