<?php

declare(strict_types=1);

namespace Tests\Support;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Tests\TestCase;

/**
 * Base for tests that touch the database.
 *
 * phpunit.xml points Doctrine at an in-memory SQLite database. Each test gets
 * a fresh application, so a fresh, empty schema built from the entities.
 */
abstract class DoctrineTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $entityManager = $this->entityManager();

        (new SchemaTool($entityManager))->createSchema(
            $entityManager->getMetadataFactory()->getAllMetadata(),
        );
    }

    protected function entityManager(): EntityManagerInterface
    {
        return $this->app->make(EntityManagerInterface::class);
    }

    /**
     * Drop Doctrine's identity map so the next read really hits the database.
     */
    protected function clearIdentityMap(): void
    {
        $this->entityManager()->clear();
    }
}
