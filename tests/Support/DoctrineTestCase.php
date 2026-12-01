<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Contracts\Mappers\PortalsMapperInterface;
use App\Contracts\Mappers\RolesMapperInterface;
use App\Contracts\Mappers\UserPermissionsMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\Portal;
use App\Entities\Role;
use App\Entities\User;
use App\Entities\UserPermission;
use App\Enums\PortalType;
use App\Enums\RoleType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Illuminate\Contracts\Hashing\Hasher;
use LogicException;
use Tests\TestCase;

/**
 * Base for tests that touch the database.
 *
 * phpunit.xml points Doctrine at an in-memory SQLite database. Each test gets
 * a fresh application, so a fresh schema built from the entities, with the
 * portals and roles reference rows that migrations would seed.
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

        $this->seedReferenceData();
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
     * Inserts a user straight through the mappers (no welcome email), with
     * access to $portal in $role. Pass $portal: null for a user with no
     * portal access.
     */
    protected function createUser(
        string $email = 'user@example.com',
        ?PortalType $portal = PortalType::Management,
        RoleType $role = RoleType::Admin,
        string $password = self::PASSWORD,
    ): User {
        $user = $this->app->make(UsersMapperInterface::class)->insert(
            new User($email, $this->app->make(Hasher::class)->make($password)),
        );

        if ($portal !== null) {
            $this->grantPortal($user, $portal, $role);
        }

        return $user;
    }

    protected function grantPortal(User $user, PortalType $portal, RoleType $role = RoleType::Admin): UserPermission
    {
        return $this->app->make(UserPermissionsMapperInterface::class)->insert(new UserPermission(
            $user,
            $this->app->make(PortalsMapperInterface::class)->findOrFail($portal->value),
            $this->app->make(RolesMapperInterface::class)->findOrFail($role->value),
        ));
    }

    /**
     * One row per enum case, in order, so the auto-increment ids on a fresh
     * table match the enum values (as the seeding migration's rows do).
     */
    private function seedReferenceData(): void
    {
        $portals = $this->app->make(PortalsMapperInterface::class);
        $roles = $this->app->make(RolesMapperInterface::class);

        foreach (PortalType::cases() as $portal) {
            self::assertSeededId($portal->value, $portals->insert(new Portal($portal->label()))->getId());
        }

        foreach (RoleType::cases() as $role) {
            self::assertSeededId($role->value, $roles->insert(new Role($role->label()))->getId());
        }
    }

    private static function assertSeededId(int $expected, ?int $actual): void
    {
        if ($expected !== $actual) {
            throw new LogicException("Reference row got id {$actual}, expected {$expected}. Keep enum values 1, 2, 3, …");
        }
    }
}
