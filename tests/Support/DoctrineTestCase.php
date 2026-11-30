<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\User;
use App\Enums\UserType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Illuminate\Contracts\Hashing\Hasher;
use Tests\TestCase;

/**
 * Base for tests that touch the database.
 *
 * phpunit.xml points Doctrine at an in-memory SQLite database. Each test gets
 * a fresh application, so a fresh, empty schema built from the entities.
 */
abstract class DoctrineTestCase extends TestCase
{
    protected const string PASSWORD = 'Secret-pass-123';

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

    /**
     * Inserts a user straight through the mapper (no welcome email).
     */
    protected function createUser(
        UserType $type = UserType::Admin,
        string $email = 'user@example.com',
        string $password = self::PASSWORD,
        string $name = 'Test User',
    ): User {
        return $this->app->make(UsersMapperInterface::class)->insert(
            new User($name, $email, $this->app->make(Hasher::class)->make($password), $type),
        );
    }
}
