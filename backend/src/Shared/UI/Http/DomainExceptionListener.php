<?php

declare(strict_types=1);

namespace App\Shared\UI\Http;

use DomainException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Messenger\Exception\HandlerFailedException;

#[AsEventListener(event: KernelEvents::EXCEPTION)]
final readonly class DomainExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $path = $event->getRequest()->getPathInfo();

        if (!('/api' === $path || str_starts_with($path, '/api/'))) {
            return;
        }

        $exception = $event->getThrowable();

        if ($exception instanceof HandlerFailedException) {
            $wrapped = $exception->getWrappedExceptions(DomainException::class);
            $exception = [] === $wrapped ? $exception : reset($wrapped);
        }

        if (!$exception instanceof DomainException) {
            return;
        }

        $event->setResponse(new JsonResponse(
            ['error' => $exception->getMessage()],
            Response::HTTP_UNPROCESSABLE_ENTITY,
        ));
    }
}
