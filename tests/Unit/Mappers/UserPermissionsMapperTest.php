<?php

declare(strict_types=1);

namespace Tests\Unit\Mappers;

use App\Contracts\Mappers\PortalsMapperInterface;
use App\Contracts\Mappers\RolesMapperInterface;
use App\Contracts\Mappers\UserPermissionsMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\UserPermission;
use App\Enums\PortalType;
use App\Enums\RoleType;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class UserPermissionsMapperTest extends DoctrineTestCase
{
    private UserPermissionsMapperInterface $permissions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->permissions = $this->app->make(UserPermissionsMapperInterface::class);
    }

    #[Test]
    public function aUsersPermissionsAreReturnedInPortalOrder(): void
    {
        $user = $this->createUser(portal: PortalType::Installer, role: RoleType::Staff);
        $this->grantPortal($user, PortalType::Management, RoleType::SuperAdmin);
        $this->createUser('someone-else@example.com');
        $this->clearIdentityMap();

        $found = $this->permissions->findForUser(
            $this->app->make(UsersMapperInterface::class)->findOrFail((string) $user->getId()),
        );

        self::assertSame(
            [[PortalType::Management, RoleType::SuperAdmin], [PortalType::Installer, RoleType::Staff]],
            array_map(static fn (UserPermission $p): array => [$p->portalType(), $p->roleType()], $found),
        );
    }

    #[Test]
    public function aPermissionCanBeFoundByUserAndPortal(): void
    {
        $user = $this->createUser(portal: PortalType::Installer);

        self::assertNotNull($this->permissions->findForUserAndPortal($user, PortalType::Installer));
        self::assertNull($this->permissions->findForUserAndPortal($user, PortalType::Management));
    }

    #[Test]
    public function permissionsGetAUuid(): void
    {
        $permission = $this->grantPortal($this->createUser(portal: null), PortalType::Management);

        self::assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', (string) $permission->getId());
    }

    #[Test]
    public function aUserHasAtMostOneRolePerPortal(): void
    {
        $user = $this->createUser(portal: PortalType::Management, role: RoleType::Admin);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->grantPortal($user, PortalType::Management, RoleType::Staff);
    }

    #[Test]
    public function deletingAUserDeletesTheirPermissions(): void
    {
        $user = $this->createUser();

        $this->app->make(UsersMapperInterface::class)->delete($user);
        $this->clearIdentityMap();

        self::assertSame(0, $this->permissions->count(), 'ON DELETE CASCADE needs SQLite foreign keys enabled.');
    }

    #[Test]
    public function aPortalInUseCannotBeDeleted(): void
    {
        $this->createUser(portal: PortalType::Installer);

        $this->expectException(ForeignKeyConstraintViolationException::class);

        $this->entityManager()->remove(
            $this->app->make(PortalsMapperInterface::class)->findOrFail(PortalType::Installer->value),
        );
        $this->entityManager()->flush();
    }

    #[Test]
    public function aRoleInUseCannotBeDeleted(): void
    {
        $this->createUser(role: RoleType::Staff);

        $this->expectException(ForeignKeyConstraintViolationException::class);

        $this->entityManager()->remove(
            $this->app->make(RolesMapperInterface::class)->findOrFail(RoleType::Staff->value),
        );
        $this->entityManager()->flush();
    }
}
