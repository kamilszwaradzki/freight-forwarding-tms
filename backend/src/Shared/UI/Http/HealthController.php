<?php

declare(strict_types=1);

namespace App\Shared\UI\Http;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

/**
 * Public endpoint for the container healthcheck: proves that nginx, PHP-FPM, Symfony
 * and PostgreSQL all answer. Returns no details, the reason of a failure goes to the log.
 */
#[AsController]
final readonly class HealthController
{
    public function __construct(
        private Connection $connection,
        private LoggerInterface $logger,
    ) {
    }

    #[Route('/health', name: 'api_health', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        try {
            $this->connection->executeQuery('SELECT 1');
        } catch (Throwable $e) {
            $this->logger->error('Health check: database unavailable', ['exception' => $e]);

            return $this->response('unavailable', Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $this->response('ok', Response::HTTP_OK);
    }

    private function response(string $status, int $code): JsonResponse
    {
        $response = new JsonResponse(['status' => $status], $code);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
