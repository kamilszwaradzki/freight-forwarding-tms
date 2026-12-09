<?php

declare(strict_types=1);

namespace App\Identity\UI\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;

final readonly class LoginFailureHandler implements AuthenticationFailureHandlerInterface
{
    public function onAuthenticationFailure(
        Request $request,
        AuthenticationException $exception,
    ): JsonResponse {
        if ($exception instanceof TooManyLoginAttemptsAuthenticationException) {
            return new JsonResponse(
                ['error' => 'Too many login attempts. Please try again later.'],
                JsonResponse::HTTP_TOO_MANY_REQUESTS,
            );
        }

        return new JsonResponse(
            ['error' => 'Invalid credentials.'],
            JsonResponse::HTTP_UNAUTHORIZED,
        );
    }
}
