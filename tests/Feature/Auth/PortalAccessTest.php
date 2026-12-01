<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\UserPermissionsMapperInterface;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class PortalAccessTest extends DoctrineTestCase
{
    #[Test]
    public function guestsCannotReachAnyPortal(): void
    {
        $this->getJson('/api/management/home')->assertUnauthorized();
        $this->getJson('/api/installer/home')->assertUnauthorized();
    }

    #[Test]
    public function usersCanReachAPortalTheyHaveAPermissionFor(): void
    {
        $this->actingAs(new AuthenticatedUser($this->createUser(portal: PortalType::Management)));

        $this->getJson('/api/management/home')
            ->assertOk()
            ->assertJsonPath('data.portals.0.label', 'Management');
    }

    #[Test]
    public function usersAreTurnedAwayFromOtherPortalsAndToldWhereToGo(): void
    {
        $this->actingAs(new AuthenticatedUser($this->createUser(portal: PortalType::Installer)));

        $this->getJson('/api/management/home')
            ->assertForbidden()
            ->assertJsonPath('redirectTo', '/installer/home');
    }

    #[Test]
    public function aUserWithBothPortalsCanReachBoth(): void
    {
        $user = $this->createUser(portal: PortalType::Management, role: RoleType::Admin);
        $this->grantPortal($user, PortalType::Installer, RoleType::Staff);
        $this->actingAs(new AuthenticatedUser($user));

        $this->getJson('/api/management/home')->assertOk();
        $this->getJson('/api/installer/home')->assertOk();
    }

    #[Test]
    public function losingEveryPermissionEndsTheSession(): void
    {
        $user = $this->createUser();
        $this->actingAs(new AuthenticatedUser($user));

        $permissions = $this->app->make(UserPermissionsMapperInterface::class);
        $permissions->delete($permissions->findForUserAndPortal($user, PortalType::Management));

        $this->getJson('/api/management/home')->assertUnauthorized();
        $this->assertGuest();
    }
}
