<?php

declare(strict_types=1);

namespace App\Identity\UI\Http;

use App\Identity\Domain\Repository\UserRepository;
use App\Shared\Application\Tenant\CurrentTenant;
use App\Shared\Domain\Model\InvalidId;
use App\Shared\Domain\Model\UserId;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class UserController extends AbstractController
{
    #[Route('/users/{id}', name: 'api_user_show', methods: ['GET'])]
    public function __invoke(
        string $id,
        CurrentTenant $currentTenant,
        UserRepository $userRepository,
    ): JsonResponse {
        try {
            $userId = UserId::fromString($id);
        } catch (InvalidId) {
            return $this->userNotFound();
        }

        $user = $userRepository->byIdInOrganization(
            $userId,
            $currentTenant->organizationId(),
        );

        if (null === $user) {
            return $this->userNotFound();
        }

        return $this->json([
            'id' => (string) $user->id(),
            'email' => $user->email()->value(),
            'role' => $user->role()->value,
        ]);
    }

    private function userNotFound(): JsonResponse
    {
        return $this->json(
            ['error' => 'Not found.'],
            Response::HTTP_NOT_FOUND,
        );
    }
}
