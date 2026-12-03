<?php

declare(strict_types=1);

namespace Tests\Unit\Mappers;

use App\Contracts\Mappers\PortalsMapperInterface;
use App\Contracts\Mappers\RolesMapperInterface;
use App\Entities\Portal;
use App\Entities\Role;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * Portals and roles.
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
}
