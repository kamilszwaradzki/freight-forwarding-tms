<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\UI\Http;

use App\Shared\UI\Http\DomainExceptionListener;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Throwable;

final class DomainExceptionListenerTest extends TestCase
{
    /**
     * @return iterable<string, array{Throwable}>
     */
    public static function domainExceptions(): iterable
    {
        yield 'thrown directly' => [new DomainException('Route must start with loading.')];
        yield 'wrapped by messenger' => [self::wrapped(new DomainException('Route must start with loading.'))];
        yield 'wrapped next to another exception' => [self::wrapped(
            new RuntimeException('Unrelated.'),
            new DomainException('Route must start with loading.'),
        )];
    }

    #[DataProvider('domainExceptions')]
    public function testTurnsDomainExceptionIntoUnprocessableEntity(Throwable $exception): void
    {
        $event = $this->event('/api/orders', $exception);

        new DomainExceptionListener()($event);

        $response = $event->getResponse();

        self::assertNotNull($response);
        self::assertSame(422, $response->getStatusCode());
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        self::assertJsonStringEqualsJsonString(
            '{"error":"Route must start with loading."}',
            (string) $response->getContent(),
        );
    }

    /**
     * @return iterable<string, array{string, Throwable}>
     */
    public static function ignoredExceptions(): iterable
    {
        yield 'other exception' => ['/api/orders', new RuntimeException('Database is down.')];
        yield 'other exception wrapped by messenger' => ['/api/orders', self::wrapped(new RuntimeException('Database is down.'))];
        yield 'domain exception outside api' => ['/health', new DomainException('Route must start with loading.')];
        yield 'path only starting like api' => ['/apiary', new DomainException('Route must start with loading.')];
    }

    #[DataProvider('ignoredExceptions')]
    public function testLeavesOtherExceptionsToDefaultHandling(string $path, Throwable $exception): void
    {
        $event = $this->event($path, $exception);

        new DomainExceptionListener()($event);

        self::assertFalse($event->hasResponse());
    }

    private static function wrapped(Throwable ...$exceptions): HandlerFailedException
    {
        return new HandlerFailedException(Envelope::wrap(new stdClass()), $exceptions);
    }

    private function event(string $path, Throwable $exception): ExceptionEvent
    {
        return new ExceptionEvent(
            $this->createStub(HttpKernelInterface::class),
            Request::create($path),
            HttpKernelInterface::MAIN_REQUEST,
            $exception,
        );
    }
}
