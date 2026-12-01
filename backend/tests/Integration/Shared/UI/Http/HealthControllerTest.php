<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\UI\Http;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HealthControllerTest extends WebTestCase
{
    public function testReturnsOkWithoutLoginWhenDatabaseAnswers(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/health');

        self::assertResponseStatusCodeSame(200);
        self::assertTrue($client->getResponse()->headers->hasCacheControlDirective('no-store'));
        self::assertJsonStringEqualsJsonString('{"status":"ok"}', (string) $client->getResponse()->getContent());
    }
}
