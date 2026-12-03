<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\CaughtEmailsMapperInterface;
use App\Contracts\Mappers\UserPermissionsMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\Business;
use App\Entities\User;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

/**
 * The Users page API, role by role. Every rule is checked on the server:
 * these tests call the endpoints directly, as each role, including with ids
 * of users the caller must not reach.
 */
final class UserManagementTest extends DoctrineTestCase
{
    private User $superAdmin;

    private Business $acme;

    private Business $bolt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = $this->createUser('boss@example.com', PortalType::Management, RoleType::SuperAdmin);
        $this->acme = $this->createBusiness('Acme Installs');
        $this->bolt = $this->createBusiness('Bolt Solar');
    }

    /*
    |--------------------------------------------------------------------------
    | Who may open the Users page at all
    |--------------------------------------------------------------------------
    */

    /**
     * @return array<string, array{PortalType, RoleType, bool}>
     */
    public static function nonManagers(): array
    {
        return [
            'management staff' => [PortalType::Management, RoleType::Staff, false],
            'installer staff' => [PortalType::Installer, RoleType::Staff, true],
            'installer admin without a business' => [PortalType::Installer, RoleType::Admin, false],
        ];
    }

    #[Test]
    #[DataProvider('nonManagers')]
    public function usersWhoCantManageUsersAreRefusedByTheServer(PortalType $portal, RoleType $role, bool $withBusiness): void
    {
        $this->actAs($this->createUser('someone@example.com', $portal, $role, business: $withBusiness ? $this->acme : null));
        $target = $this->installer('target@example.com', $this->acme);
        $slug = $portal->slug();

        $this->getJson("/api/{$slug}/users")->assertForbidden();
        $this->postJson("/api/{$slug}/users", $this->details('new@example.com', $portal))->assertForbidden();
        $this->putJson("/api/{$slug}/users/{$target->getId()}", $this->details('x@example.com', $portal))->assertForbidden();
        $this->deleteJson("/api/{$slug}/users/{$target->getId()}")->assertForbidden();

        self::assertNotNull($this->users()->findActive((string) $target->getId()));
    }

    #[Test]
    public function guestsAreAskedToSignIn(): void
    {
        $this->getJson('/api/management/users')->assertUnauthorized();
        $this->getJson('/api/installer/users')->assertUnauthorized();
    }

    #[Test]
    public function aPortalYouDontHaveIsClosedEvenIfYouManageAnother(): void
    {
        $this->actAs($this->superAdmin);

        $this->getJson('/api/installer/users')->assertForbidden();
    }

    #[Test]
    public function theSessionTellsTheFrontendWhatEachPortalAllows(): void
    {
        $this->actAs($this->superAdmin);

        $this->getJson('/api/auth/session')
            ->assertJsonPath('data.portals.0.abilities', ['manage-users', 'manage-businesses', 'allocate-leads', 'manage-leads', 'update-lead-status']);

        $this->actAs($this->createUser('admin@example.com', PortalType::Management, RoleType::Admin));
        $this->getJson('/api/auth/session')->assertJsonPath('data.portals.0.abilities', ['manage-users', 'manage-businesses', 'allocate-leads', 'manage-leads', 'update-lead-status']);

        $this->actAs($this->createUser('staff@example.com', PortalType::Management, RoleType::Staff));
        $this->getJson('/api/auth/session')->assertJsonPath('data.portals.0.abilities', ['allocate-leads', 'manage-leads', 'update-lead-status']);

        $this->actAs($this->installer('ia@example.com', $this->acme, RoleType::Admin));
        $this->getJson('/api/auth/session')
            ->assertJsonPath('data.portals.0.abilities', ['manage-users', 'manage-own-business', 'update-lead-status', 'add-lead-notes', 'view-own-business'])
            ->assertJsonPath('data.portals.0.business.name', 'Acme Installs');

        $this->actAs($this->installer('is@example.com', $this->acme));
        $this->getJson('/api/auth/session')->assertJsonPath('data.portals.0.abilities', ['update-lead-status', 'add-lead-notes', 'view-own-business']);
    }

    /*
    |--------------------------------------------------------------------------
    | Management Super Admin
    |--------------------------------------------------------------------------
    */

    #[Test]
    public function superAdminsSeeAndManageEveryoneExceptSuperAdmins(): void
    {
        $this->createUser('other-boss@example.com', PortalType::Management, RoleType::SuperAdmin);
        $this->createUser('manager@example.com', PortalType::Management, RoleType::Staff);
        $this->installer('fitter@example.com', $this->acme);

        $response = $this->actAs($this->superAdmin)->getJson('/api/management/users')->assertOk();

        // Super Admins (including the signed-in one) are not listed at all.
        self::assertSame([
            'fitter@example.com' => true,
            'manager@example.com' => true,
        ], $this->manageableByEmail($response->json('data')));

        $response
            ->assertJsonPath('meta.portals.*.type', ['management', 'installer'])
            ->assertJsonPath('meta.roles.*.slug', ['admin', 'staff'])
            ->assertJsonPath('meta.businesses.*.name', ['Acme Installs', 'Bolt Solar'])
            ->assertJsonPath('meta.businessFixed', false);
    }

    #[Test]
    public function superAdminsAddInstallersToABusinessAndTheyAreInvited(): void
    {
        $this->actAs($this->superAdmin)
            ->postJson('/api/management/users', $this->details('New@Example.com', PortalType::Installer, 'admin', $this->acme))
            ->assertCreated()
            ->assertJsonPath('data.email', 'new@example.com')
            ->assertJsonPath('data.portals.0.type', 'installer')
            ->assertJsonPath('data.portals.0.role.slug', 'admin')
            ->assertJsonPath('data.portals.0.business.id', $this->acme->getId());

        $email = $this->app->make(CaughtEmailsMapperInterface::class)->findLatest(1)[0];
        self::assertSame("You've been invited to the ICAAL Lead Management Dashboard", $email->getSubject());
        self::assertStringContainsString('Admin access to the Installer portal', $email->getTextBody());
    }

    #[Test]
    public function nobodyCanGiveOutTheSuperAdminRole(): void
    {
        $this->actAs($this->superAdmin)
            ->postJson('/api/management/users', $this->details('new@example.com', PortalType::Management, 'super-admin'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.role.0', "You can't give the Super Admin role.");
    }

    #[Test]
    public function installersNeedARealBusiness(): void
    {
        $this->actAs($this->superAdmin);

        $this->postJson('/api/management/users', $this->details('new@example.com', PortalType::Installer))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['business_id']);

        $this->postJson('/api/management/users', [
            ...$this->details('new@example.com', PortalType::Installer),
            'business_id' => '00000000-0000-4000-8000-000000000000',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.business_id.0', 'That business does not exist.');
    }

    #[Test]
    public function managementUsersNeverKeepABusiness(): void
    {
        $this->actAs($this->superAdmin)
            ->postJson('/api/management/users', $this->details('new@example.com', PortalType::Management, 'staff', $this->acme))
            ->assertCreated()
            ->assertJsonPath('data.portals.0.business', null);
    }

    #[Test]
    public function editingAUserChangesTheirEmailPortalRoleAndBusiness(): void
    {
        $user = $this->installer('fitter@example.com', $this->acme);

        $this->actAs($this->superAdmin)
            ->putJson("/api/management/users/{$user->getId()}", $this->details('fitter@bolt.example', PortalType::Installer, 'admin', $this->bolt))
            ->assertOk()
            ->assertJsonPath('data.email', 'fitter@bolt.example')
            ->assertJsonPath('data.portals.0.role.slug', 'admin')
            ->assertJsonPath('data.portals.0.business.name', 'Bolt Solar');

        $this->putJson("/api/management/users/{$user->getId()}", $this->details('fitter@bolt.example', PortalType::Management, 'staff'))
            ->assertOk()
            ->assertJsonCount(1, 'data.portals')
            ->assertJsonPath('data.portals.0.type', 'management')
            ->assertJsonPath('data.portals.0.business', null);
    }

    #[Test]
    public function editingCantTakeAnotherUsersEmail(): void
    {
        $user = $this->installer('fitter@example.com', $this->acme);

        $this->actAs($this->superAdmin)
            ->putJson("/api/management/users/{$user->getId()}", $this->details('boss@example.com', PortalType::Installer, 'staff', $this->acme))
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'A user with this email address already exists.');
    }

    #[Test]
    public function superAdminAccountsAreNotReachableFromTheUsersPage(): void
    {
        $other = $this->createUser('other-boss@example.com', PortalType::Management, RoleType::SuperAdmin);

        $this->actAs($this->superAdmin);

        foreach ([$other, $this->superAdmin] as $superAdmin) {
            $this->putJson("/api/management/users/{$superAdmin->getId()}", $this->details('x@example.com', PortalType::Management))
                ->assertNotFound();
            $this->deleteJson("/api/management/users/{$superAdmin->getId()}")->assertNotFound();
        }

        $this->clearIdentityMap();
        self::assertSame('other-boss@example.com', $this->users()->findOrFail((string) $other->getId())->getEmail());
    }

    #[Test]
    public function adminsCantEditOrRemoveThemselves(): void
    {
        $admin = $this->createUser('admin@example.com', PortalType::Management, RoleType::Admin);

        $this->actAs($admin)
            ->getJson('/api/management/users')
            ->assertJsonPath('data.0.email', 'admin@example.com')
            ->assertJsonPath('data.0.canManage', false);

        $this->deleteJson("/api/management/users/{$admin->getId()}")
            ->assertUnprocessable()
            ->assertJsonPath('errors.user.0', "You can't remove your own account.");
        $this->putJson("/api/management/users/{$admin->getId()}", $this->details('admin@example.com', PortalType::Management))
            ->assertUnprocessable()
            ->assertJsonPath('errors.user.0', "You can't edit your own account here.");
    }

    #[Test]
    public function removingAUserStopsThemSigningInAndAddingThemAgainRestoresThem(): void
    {
        $user = $this->installer('leaving@example.com', $this->acme);

        $this->actAs($this->superAdmin)->deleteJson("/api/management/users/{$user->getId()}")->assertNoContent();

        $this->clearIdentityMap();
        self::assertTrue($this->users()->findOrFail((string) $user->getId())->isDeleted());

        $this->postJson('/api/management/users', $this->details('leaving@example.com', PortalType::Installer, 'staff', $this->bolt))
            ->assertCreated()
            ->assertJsonPath('data.id', $user->getId())
            ->assertJsonPath('data.portals.0.business.name', 'Bolt Solar');
    }

    #[Test]
    public function invalidInputIsRejected(): void
    {
        $this->actAs($this->superAdmin)
            ->postJson('/api/management/users', ['email' => 'not-an-email', 'portal' => 'boss', 'role' => '', 'business_id' => 'x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'portal', 'role', 'business_id']);
    }

    #[Test]
    public function unknownIdsAreNotFound(): void
    {
        $this->actAs($this->superAdmin)
            ->deleteJson('/api/management/users/00000000-0000-4000-8000-000000000000')
            ->assertNotFound();
    }

    /*
    |--------------------------------------------------------------------------
    | Management Admin
    |--------------------------------------------------------------------------
    */

    #[Test]
    public function managementAdminsOnlySeeAndManageManagementUsers(): void
    {
        $admin = $this->createUser('admin@example.com', PortalType::Management, RoleType::Admin);
        $this->createUser('peer@example.com', PortalType::Management, RoleType::Admin);
        $this->createUser('staff@example.com', PortalType::Management, RoleType::Staff);
        $this->installer('fitter@example.com', $this->acme);
        // Both portals: left to a Super Admin, who can give both.
        $both = $this->createUser('both@example.com', PortalType::Management, RoleType::Staff);
        $this->grantPortal($both, PortalType::Installer, RoleType::Staff, $this->acme);

        $response = $this->actAs($admin)->getJson('/api/management/users')->assertOk();

        self::assertSame([
            'admin@example.com' => false,
            'peer@example.com' => true,
            'staff@example.com' => true,
        ], $this->manageableByEmail($response->json('data')));

        // The form only offers the Management portal, so no businesses.
        $response
            ->assertJsonPath('meta.portals.*.type', ['management'])
            ->assertJsonPath('meta.businesses', []);
    }

    #[Test]
    public function managementAdminsCantReachInstallersOrUsersWithBothPortals(): void
    {
        $admin = $this->createUser('admin@example.com', PortalType::Management, RoleType::Admin);
        $fitter = $this->installer('fitter@example.com', $this->acme);
        $both = $this->createUser('both@example.com', PortalType::Management, RoleType::Staff);
        $this->grantPortal($both, PortalType::Installer, RoleType::Staff, $this->acme);

        $this->actAs($admin);

        foreach ([$fitter, $both] as $user) {
            $this->putJson("/api/management/users/{$user->getId()}", $this->details((string) $user->getEmail(), PortalType::Management))
                ->assertNotFound();
            $this->deleteJson("/api/management/users/{$user->getId()}")->assertNotFound();
            $this->get("/api/management/users/{$user->getId()}/avatar")->assertNotFound();
        }

        // Nothing changed: both still have all their access.
        $this->clearIdentityMap();
        self::assertCount(1, $this->app->make(UserPermissionsMapperInterface::class)->findForUser($this->users()->findOrFail((string) $fitter->getId())));
        self::assertCount(2, $this->app->make(UserPermissionsMapperInterface::class)->findForUser($this->users()->findOrFail((string) $both->getId())));
    }

    #[Test]
    public function managementAdminsCantGiveInstallerAccess(): void
    {
        $admin = $this->createUser('admin@example.com', PortalType::Management, RoleType::Admin);
        $staff = $this->createUser('staff@example.com', PortalType::Management, RoleType::Staff);

        $this->actAs($admin)
            ->postJson('/api/management/users', $this->details('new@example.com', PortalType::Installer, 'staff', $this->acme))
            ->assertUnprocessable()
            ->assertJsonPath('errors.portal.0', "You can't give access to the Installer portal.");

        // Nor move a manager into the Installer portal.
        $this->putJson("/api/management/users/{$staff->getId()}", $this->details('staff@example.com', PortalType::Installer, 'staff', $this->acme))
            ->assertUnprocessable();

        self::assertNull($this->users()->findActiveByEmail('new@example.com'));
    }

    #[Test]
    public function managementAdminsCanAddAndChangeManagers(): void
    {
        $admin = $this->createUser('admin@example.com', PortalType::Management, RoleType::Admin);
        $staff = $this->createUser('staff@example.com', PortalType::Management, RoleType::Staff);

        $this->actAs($admin)
            ->postJson('/api/management/users', $this->details('new@example.com', PortalType::Management, 'staff'))
            ->assertCreated();
        $this->putJson("/api/management/users/{$staff->getId()}", $this->details('staff@example.com', PortalType::Management, 'admin'))
            ->assertOk()
            ->assertJsonPath('data.portals.0.role.slug', 'admin');
    }

    #[Test]
    public function managementSuperAdminsStillManageInstallers(): void
    {
        $fitter = $this->installer('fitter@example.com', $this->acme);

        $this->actAs($this->superAdmin)
            ->postJson('/api/management/users', $this->details('new@example.com', PortalType::Installer, 'staff', $this->acme))
            ->assertCreated()
            ->assertJsonPath('data.portals.0.business.name', 'Acme Installs');

        $this->putJson("/api/management/users/{$fitter->getId()}", $this->details('fitter@example.com', PortalType::Installer, 'admin', $this->bolt))
            ->assertOk()
            ->assertJsonPath('data.portals.0.role.slug', 'admin')
            ->assertJsonPath('data.portals.0.business.name', 'Bolt Solar');

        $this->deleteJson("/api/management/users/{$fitter->getId()}")->assertNoContent();
    }

    #[Test]
    public function managementAdminsCantReachSuperAdmins(): void
    {
        $this->actAs($this->createUser('admin@example.com', PortalType::Management, RoleType::Admin));

        $this->putJson("/api/management/users/{$this->superAdmin->getId()}", $this->details('boss@example.com', PortalType::Management))
            ->assertNotFound();
        $this->deleteJson("/api/management/users/{$this->superAdmin->getId()}")->assertNotFound();
    }

    /*
    |--------------------------------------------------------------------------
    | Installer Admin
    |--------------------------------------------------------------------------
    */

    #[Test]
    public function installerAdminsOnlySeeTheirOwnBusiness(): void
    {
        $admin = $this->installer('ia@acme.example', $this->acme, RoleType::Admin);
        $this->installer('fitter@acme.example', $this->acme);
        $this->installer('fitter@bolt.example', $this->bolt);
        $this->installer('top@acme.example', $this->acme, RoleType::SuperAdmin);
        $this->createUser('manager@example.com', PortalType::Management, RoleType::Staff);

        // Own business only, and never Super Admins.
        $this->actAs($admin)
            ->getJson('/api/installer/users')
            ->assertOk()
            ->assertJsonPath('data.*.email', ['fitter@acme.example', 'ia@acme.example'])
            ->assertJsonPath('data.*.canManage', [true, false])
            ->assertJsonPath('meta.portals.*.type', ['installer'])
            ->assertJsonPath('meta.businesses.*.name', ['Acme Installs'])
            ->assertJsonPath('meta.businessFixed', true);
    }

    #[Test]
    public function installerAdminsCantReachUsersOfAnotherBusinessOrManagementByTheirId(): void
    {
        $admin = $this->installer('ia@acme.example', $this->acme, RoleType::Admin);
        $other = $this->installer('fitter@bolt.example', $this->bolt);
        $manager = $this->createUser('manager@example.com', PortalType::Management, RoleType::Staff);

        $this->actAs($admin);

        foreach ([$other, $manager, $this->superAdmin] as $user) {
            $this->putJson("/api/installer/users/{$user->getId()}", $this->details('x@example.com', PortalType::Installer, 'staff'))
                ->assertNotFound();
            $this->deleteJson("/api/installer/users/{$user->getId()}")->assertNotFound();
        }

        $this->clearIdentityMap();
        self::assertSame('fitter@bolt.example', $this->users()->findOrFail((string) $other->getId())->getEmail());
        self::assertFalse($this->users()->findOrFail((string) $manager->getId())->isDeleted());
    }

    #[Test]
    public function installerAdminsAddUsersToTheirOwnBusinessOnly(): void
    {
        $admin = $this->installer('ia@acme.example', $this->acme, RoleType::Admin);
        $this->actAs($admin);

        // No business given: their own is used.
        $this->postJson('/api/installer/users', $this->details('new@acme.example', PortalType::Installer))
            ->assertCreated()
            ->assertJsonPath('data.portals.0.business.id', $this->acme->getId());

        $this->postJson('/api/installer/users', $this->details('sneaky@bolt.example', PortalType::Installer, 'staff', $this->bolt))
            ->assertUnprocessable()
            ->assertJsonPath('errors.business_id.0', 'You can only add users to your own business.');

        $this->postJson('/api/installer/users', $this->details('manager@example.com', PortalType::Management))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['portal']);
    }

    #[Test]
    public function installerAdminsManageUsersOfTheirBusiness(): void
    {
        $admin = $this->installer('ia@acme.example', $this->acme, RoleType::Admin);
        $fitter = $this->installer('fitter@acme.example', $this->acme);

        $this->actAs($admin)
            ->putJson("/api/installer/users/{$fitter->getId()}", $this->details('fitter@acme.example', PortalType::Installer, 'admin'))
            ->assertOk()
            ->assertJsonPath('data.portals.0.role.slug', 'admin')
            ->assertJsonPath('data.portals.0.business.id', $this->acme->getId());

        $this->putJson("/api/installer/users/{$fitter->getId()}", $this->details('fitter@acme.example', PortalType::Installer, 'staff', $this->bolt))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['business_id']);

        $this->deleteJson("/api/installer/users/{$fitter->getId()}")->assertNoContent();
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function actAs(User $user): self
    {
        return $this->actingAs(new AuthenticatedUser($user));
    }

    private function installer(string $email, Business $business, RoleType $role = RoleType::Staff): User
    {
        return $this->createUser($email, PortalType::Installer, $role, business: $business);
    }

    /**
     * @return array<string, mixed>
     */
    private function details(string $email, PortalType $portal, string $role = 'staff', ?Business $business = null): array
    {
        return [
            'email' => $email,
            'portal' => $portal->slug(),
            'role' => $role,
            'business_id' => $business?->getId(),
        ];
    }

    /**
     * @param list<array{email: string, canManage: bool}> $users
     *
     * @return array<string, bool>
     */
    private function manageableByEmail(array $users): array
    {
        $map = [];

        foreach ($users as $user) {
            $map[$user['email']] = $user['canManage'];
        }

        ksort($map);

        return $map;
    }

    private function users(): UsersMapperInterface
    {
        return $this->app->make(UsersMapperInterface::class);
    }
}
