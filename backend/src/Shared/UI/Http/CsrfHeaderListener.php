<?php

declare(strict_types=1);

namespace App\Shared\UI\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[AsEventListener(event: KernelEvents::REQUEST, priority: 4)]
final readonly class CsrfHeaderListener
{
    public function __construct(
        private CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $path = $request->getPathInfo();

        if (
            !('/api' === $path || str_starts_with($path, '/api/'))
            || $request->isMethodSafe()
            || '/api/login' === $path
        ) {
            return;
        }

        $token = $request->headers->get('X-CSRF-Token');

        if (
            null === $token
            || !$this->csrfTokenManager->isTokenValid(
                new CsrfToken('api', $token),
            )
        ) {
            $event->setResponse(new JsonResponse(
                ['error' => 'Invalid CSRF token.'],
                Response::HTTP_FORBIDDEN,
            ));
        }
    }
}
