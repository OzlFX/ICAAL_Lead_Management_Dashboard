<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Auth\AuthenticatedUser;
use App\Enums\UserType;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class PortalAccessTest extends DoctrineTestCase
{
    #[Test]
    public function guestsCannotReachAnyPortal(): void
    {
        $this->getJson('/api/admin/home')->assertUnauthorized();
        $this->getJson('/api/client/home')->assertUnauthorized();
    }

    #[Test]
    public function usersCanReachTheirOwnPortal(): void
    {
        $this->actingAs(new AuthenticatedUser($this->createUser(UserType::Admin)));

        $this->getJson('/api/admin/home')
            ->assertOk()
            ->assertJsonPath('data.portal.label', 'Admin');
    }

    #[Test]
    public function usersAreTurnedAwayFromAnotherPortalAndToldWhereToGo(): void
    {
        $this->actingAs(new AuthenticatedUser($this->createUser(UserType::Client)));

        $this->getJson('/api/admin/home')
            ->assertForbidden()
            ->assertJsonPath('redirectTo', '/client/home');
    }
}
