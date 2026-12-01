<?php

declare(strict_types=1);

namespace Tests\Unit\Mappers;

use App\Contracts\Mappers\ManagementPermissionsMapperInterface;
use App\Contracts\Mappers\PortalsMapperInterface;
use App\Contracts\Mappers\RolesMapperInterface;
use App\Entities\ManagementPermission;
use App\Entities\Portal;
use App\Entities\Role;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * Portals, roles and management permissions.
 */
final class ReferenceDataMappersTest extends DoctrineTestCase
{
    #[Test]
    public function portalsAndRolesAreReadable(): void
    {
        $portals = array_map(
            static fn (Portal $p): string => $p->getName(),
            $this->app->make(PortalsMapperInterface::class)->findAll(),
        );
        $roles = array_map(
            static fn (Role $r): string => $r->getName(),
            $this->app->make(RolesMapperInterface::class)->findAll(),
        );

        self::assertSame(['Management', 'Installer'], $portals);
        self::assertSame(['Super Admin', 'Admin', 'Staff'], $roles);
    }

    #[Test]
    public function managementPermissionsCanBeAddedChangedAndRemoved(): void
    {
        $mapper = $this->app->make(ManagementPermissionsMapperInterface::class);

        $permission = $mapper->insert(new ManagementPermission('  View every lead  '));
        self::assertNotNull($permission->getId());
        self::assertSame('View every lead', $permission->getDescription());

        $permission->describe('View and assign every lead');
        $mapper->update($permission);
        $this->clearIdentityMap();

        $stored = $mapper->findOrFail((int) $permission->getId());
        self::assertSame('View and assign every lead', $stored->getDescription());

        $mapper->delete($stored);
        self::assertSame(0, $mapper->count());
    }
}
