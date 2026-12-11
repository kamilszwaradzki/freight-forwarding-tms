<?php

declare(strict_types=1);

namespace App\Tests\Security\Identity;

use App\Identity\Domain\Model\Organization;
use App\Identity\Infrastructure\Persistence\Doctrine\DoctrineOrganizationRepository;
use App\Shared\Domain\Model\OrganizationId;
use App\Shared\Domain\Model\UserId;
use App\Tests\Support\ApiTestHelpers;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class CrossTenantUserAccessTest extends WebTestCase
{
    use ApiTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiClient();
    }

    public function testForeignUserIsIndistinguishableFromNonexistent(): void
    {
        $organizationA = $this->createOrganization('organization_a');
        $organizationB = $this->createOrganization('organization_b');

        $this->createUser('user-a@example.com', 'password', organizationId: $organizationA->id());
        $userB = $this->createUser('user-b@example.com', 'password', organizationId: $organizationB->id());

        // We force a read from the database instead of using the Doctrine identity map.
        $this->entityManager->clear();

        $this->login('user-a@example.com', 'password');

        $responseBodies = [];

        foreach ([
            (string) $userB->id(),
            (string) UserId::generate(),
            'abc',
        ] as $id) {
            $this->client->request('GET', '/api/users/'.$id);

            self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

            $responseBodies[] = (string) $this->client->getResponse()->getContent();
        }

        self::assertSame($responseBodies[0], $responseBodies[1]);
        self::assertSame($responseBodies[1], $responseBodies[2]);
    }

    public function testUserCanSeeUserFromOwnOrganization(): void
    {
        $organization = $this->createOrganization('organization_a');
        $user = $this->createUser('user-a@example.com', 'password', organizationId: $organization->id());

        $this->entityManager->clear();

        $this->login('user-a@example.com', 'password');

        $this->client->request('GET', '/api/users/'.(string) $user->id());

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $response = json_decode(
            (string) $this->client->getResponse()->getContent(),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );

        self::assertSame((string) $user->id(), $response['id']);
        self::assertArrayNotHasKey('passwordHash', $response);
    }

    private function createOrganization(string $name): Organization
    {
        $organization = new Organization(OrganizationId::generate(), $name);

        new DoctrineOrganizationRepository($this->entityManager)->save($organization);

        return $organization;
    }
}
