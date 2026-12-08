<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Infrastructure;

use App\Identity\Domain\Model\Organization;
use App\Identity\Infrastructure\Persistence\Doctrine\DoctrineOrganizationRepository;
use App\Shared\Domain\Model\OrganizationId;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DoctrineOrganizationRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);
    }

    public function testSavesAndFindsOrganizationById(): void
    {
        $organizations = new DoctrineOrganizationRepository($this->entityManager);

        $name = 'example-org';
        $organization = new Organization(OrganizationId::generate(), $name);
        $organizations->save($organization);

        $this->entityManager->clear();

        $byId = $organizations->byId($organization->id());
        $this->assertNotNull($byId);
        $this->assertTrue($byId->id()->equals($organization->id()));
        $this->assertSame($name, $byId->name());
    }

    public function testReturnsNullForUnknownId(): void
    {
        $organizations = new DoctrineOrganizationRepository($this->entityManager);

        $this->assertNull($organizations->byId(OrganizationId::generate()));
    }
}
