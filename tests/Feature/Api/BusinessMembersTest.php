<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\BusinessesMapperInterface;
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
 * A business's users on the Installers page
 * (/api/management/businesses/{id}/users): Management Super Admins and
 * Admins add them (from the accounts with only Installer access and no
 * business), remove, disable and enable them. Super Admin accounts are
 * never listed or reachable, nobody changes their own account, and only a
 * Super Admin changes an account that also has Management access.
 */
final class BusinessMembersTest extends DoctrineTestCase
{
    private Business $sunny;

    private Business $warm;

    private User $fitter;

    private User $disabled;

    private User $both;

    private User $warmFitter;

    private User $free;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sunny = $this->createBusiness('Sunny Panels', 'Solar');
        $this->warm = $this->createBusiness('Warm Homes', 'Boiler');

        $this->fitter = $this->createUser('fitter@sunny.example', PortalType::Installer, RoleType::Staff, business: $this->sunny);
        $this->disabled = $this->createUser('gone@sunny.example', PortalType::Installer, RoleType::Admin, business: $this->sunny);
        $this->app->make(UsersMapperInterface::class)->softDelete($this->disabled);
        $this->both = $this->createUser('both@icaal.example', PortalType::Management, RoleType::Staff);
        $this->grantPortal($this->both, PortalType::Installer, RoleType::Admin, $this->sunny);
        $this->createUser('boss@sunny.example', PortalType::Installer, RoleType::SuperAdmin, business: $this->sunny);
        $this->warmFitter = $this->createUser('fitter@warm.example', PortalType::Installer, RoleType::Staff, business: $this->warm);

        // Installer access but no business: only the first can be added.
        $this->free = $this->createUser('free@installer.example', PortalType::Installer, RoleType::Staff);
        $goneFree = $this->createUser('gone-free@installer.example', PortalType::Installer, RoleType::Staff);
        $this->app->make(UsersMapperInterface::class)->softDelete($goneFree);
        $this->createUser('boss-free@installer.example', PortalType::Installer, RoleType::SuperAdmin);
        $bothFree = $this->createUser('both-free@icaal.example', PortalType::Management, RoleType::Staff);
        $this->grantPortal($bothFree, PortalType::Installer, RoleType::Staff);
        $this->createUser('ops@icaal.example', PortalType::Management, RoleType::Staff);
    }

    /**
     * @return array<string, array{RoleType}>
     */
    public static function managers(): array
    {
        return ['super admin' => [RoleType::SuperAdmin], 'admin' => [RoleType::Admin]];
    }

    #[Test]
    #[DataProvider('managers')]
    public function managersSeeEveryUserOfTheBusinessExceptSuperAdmins(RoleType $role): void
    {
        $this->actAsManager($role);

        $response = $this->getJson($this->usersUrl())
            ->assertOk()
            ->assertJsonPath('data.*.email', ['both@icaal.example', 'fitter@sunny.example', 'gone@sunny.example'])
            ->assertJsonPath('data.1.role.slug', 'staff')
            ->assertJsonPath('data.1.disabled', false)
            ->assertJsonPath('data.2.disabled', true)
            ->assertJsonPath('data.0.managementAccess', true)
            ->assertJsonPath('meta.roles.*.slug', ['admin', 'staff']);

        // Only a Super Admin may change the account that also has Management access.
        self::assertSame(
            [$role === RoleType::SuperAdmin, true, true],
            array_column($response->json('data'), 'canManage'),
        );
    }

    #[Test]
    public function addUserOffersOnlyActiveInstallerOnlyAccountsWithNoBusiness(): void
    {
        $this->actAsManager(RoleType::Admin);

        $this->getJson($this->usersUrl())
            ->assertOk()
            ->assertJsonPath('meta.available.*.email', ['free@installer.example'])
            ->assertJsonPath('meta.available.0.role', 'staff');
    }

    #[Test]
    #[DataProvider('managers')]
    public function addingAssignsTheChosenAccountToTheBusiness(RoleType $role): void
    {
        $this->actAsManager($role);

        $this->postJson($this->usersUrl(), ['user_id' => $this->free->getId(), 'role' => 'admin'])
            ->assertCreated()
            ->assertJsonPath('data.email', 'free@installer.example')
            ->assertJsonPath('data.role.slug', 'admin')
            ->assertJsonPath('data.disabled', false);

        $this->getJson($this->usersUrl())
            ->assertJsonPath('data.*.email', ['both@icaal.example', 'fitter@sunny.example', 'free@installer.example', 'gone@sunny.example'])
            ->assertJsonPath('meta.available', []);
        $this->clearIdentityMap();
        $this->assertInstallerOf($this->sunny, $this->app->make(UsersMapperInterface::class)->findOrFail((string) $this->free->getId()), RoleType::Admin);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unavailableAccounts(): array
    {
        return [
            'already in this business' => ['fitter@sunny.example'],
            'in another business' => ['fitter@warm.example'],
            'disabled, no business' => ['gone-free@installer.example'],
            'management only' => ['ops@icaal.example'],
            'management and installer, no business' => ['both-free@icaal.example'],
            'installer super admin, no business' => ['boss-free@installer.example'],
        ];
    }

    #[Test]
    #[DataProvider('unavailableAccounts')]
    public function accountsOffTheListCantBeAdded(string $email): void
    {
        $this->actAsManager(RoleType::SuperAdmin);
        $users = $this->app->make(UsersMapperInterface::class);
        $user = $users->findActiveByEmail($email) ?? $users->findDeletedByEmail($email) ?? self::fail("No {$email}.");

        $this->postJson($this->usersUrl(), ['user_id' => $user->getId(), 'role' => 'staff'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.user_id.0', 'Choose a user from the list.');
    }

    #[Test]
    public function unknownUsersAndTheSuperAdminRoleAreRefused(): void
    {
        $this->actAsManager(RoleType::SuperAdmin);

        $this->postJson($this->usersUrl(), ['user_id' => '00000000-0000-4000-8000-000000000000', 'role' => 'staff'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.user_id.0', 'Choose a user from the list.');
        $this->postJson($this->usersUrl(), ['user_id' => $this->free->getId(), 'role' => 'super-admin'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);
        $this->postJson($this->usersUrl(), ['user_id' => 'not-an-id', 'role' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id', 'role']);

        $boss = $this->app->make(UsersMapperInterface::class)->findActiveByEmail('boss@sunny.example') ?? self::fail('Missing.');
        $this->postJson($this->usersUrl($boss) . '/disable')->assertNotFound();
        $this->deleteJson($this->usersUrl($boss))->assertNotFound();
    }
    #[Test]
    #[DataProvider('managers')]
    public function disablingStopsSigningInAndEnablingLetsThemBackIn(RoleType $role): void
    {
        $this->actAsManager($role);

        $this->postJson($this->usersUrl($this->fitter) . '/disable')->assertOk()->assertJsonPath('data.disabled', true);
        $this->assertSignInFails('fitter@sunny.example');

        $this->actAsManager($role, 'manager2@icaal.example');
        $this->postJson($this->usersUrl($this->fitter) . '/enable')->assertOk()->assertJsonPath('data.disabled', false);
        $this->app->make('auth')->forgetGuards();
        $this->postJson('/api/auth/login', ['email' => 'fitter@sunny.example', 'password' => self::PASSWORD])->assertOk();
    }

    #[Test]
    public function removingTakesAwayTheBusinessButKeepsTheAccount(): void
    {
        $this->actAsManager(RoleType::Admin);

        $this->deleteJson($this->usersUrl($this->fitter))->assertNoContent();

        // Out of the business, but still an installer: back on the Add user list.
        $this->getJson($this->usersUrl())
            ->assertJsonPath('data.*.email', ['both@icaal.example', 'gone@sunny.example'])
            ->assertJsonPath('meta.available.*.email', ['fitter@sunny.example', 'free@installer.example']);
        $this->clearIdentityMap();
        $user = $this->app->make(UsersMapperInterface::class)->findActive((string) $this->fitter->getId()) ?? self::fail('Should stay.');
        $permissions = $this->app->make(UserPermissionsMapperInterface::class)->findForUser($user);
        self::assertCount(1, $permissions);
        self::assertSame(PortalType::Installer, $permissions[0]->portalType());
        self::assertNull($permissions[0]->getBusiness());

        // ...so another business can take them on.
        $this->postJson($this->usersUrl(null, $this->warm), ['user_id' => $this->fitter->getId(), 'role' => 'staff'])->assertCreated();
        $this->clearIdentityMap();
        $this->assertInstallerOf($this->warm, $this->app->make(UsersMapperInterface::class)->findOrFail((string) $this->fitter->getId()), RoleType::Staff);
    }

    #[Test]
    public function adminsCantChangeAccountsThatAlsoHaveManagementAccess(): void
    {
        $this->actAsManager(RoleType::Admin);

        $this->postJson($this->usersUrl($this->both) . '/disable')->assertForbidden();
        $this->deleteJson($this->usersUrl($this->both))->assertForbidden();

        $this->actAsManager(RoleType::SuperAdmin, 'super@icaal.example');
        $this->deleteJson($this->usersUrl($this->both))->assertNoContent();

        $this->clearIdentityMap();
        $both = $this->app->make(UsersMapperInterface::class)->findOrFail((string) $this->both->getId());
        $portals = array_map(static fn ($p) => $p->portalType(), $this->app->make(UserPermissionsMapperInterface::class)->findForUser($both));
        self::assertSame([PortalType::Management], $portals);
    }

    #[Test]
    public function managersCantChangeTheirOwnAccount(): void
    {
        // (A Super Admin manager is never listed at all.)
        $manager = $this->actAsManager(RoleType::Admin);
        $this->grantPortal($manager, PortalType::Installer, RoleType::Admin, $this->sunny);

        $this->getJson($this->usersUrl())->assertJsonPath('data.3.email', 'manager@icaal.example')->assertJsonPath('data.3.canManage', false);
        $this->postJson($this->usersUrl($manager) . '/disable')->assertForbidden();
        $this->deleteJson($this->usersUrl($manager))->assertForbidden();
    }

    #[Test]
    public function usersOfAnotherBusinessAreNotFound(): void
    {
        $this->actAsManager(RoleType::SuperAdmin);

        $this->deleteJson($this->usersUrl($this->warmFitter))->assertNotFound();
        $this->postJson($this->usersUrl($this->warmFitter) . '/disable')->assertNotFound();
        $this->postJson($this->usersUrl($this->warmFitter) . '/enable')->assertNotFound();
        $this->postJson('/api/management/businesses/' . $this->sunny->getId() . '/users/00000000-0000-4000-8000-000000000000/disable')
            ->assertNotFound();

        $this->clearIdentityMap();
        self::assertNotNull($this->app->make(UsersMapperInterface::class)->findActive((string) $this->warmFitter->getId()));
    }

    #[Test]
    public function archivedBusinessesHaveNoUsersPage(): void
    {
        $this->sunny->archive();
        $this->app->make(BusinessesMapperInterface::class)->update($this->sunny);
        $this->actAsManager(RoleType::SuperAdmin);

        $this->getJson($this->usersUrl())->assertNotFound();
        $this->postJson($this->usersUrl(), ['user_id' => $this->free->getId(), 'role' => 'staff'])->assertNotFound();
        $this->postJson($this->usersUrl($this->disabled) . '/enable')->assertNotFound();
    }

    /**
     * @return array<string, array{PortalType, RoleType}>
     */
    public static function everyoneElse(): array
    {
        return [
            'management staff' => [PortalType::Management, RoleType::Staff],
            'installer admin' => [PortalType::Installer, RoleType::Admin],
            'installer staff' => [PortalType::Installer, RoleType::Staff],
        ];
    }

    #[Test]
    #[DataProvider('everyoneElse')]
    public function nobodyElseCanManageABusinessesUsers(PortalType $portal, RoleType $role): void
    {
        $business = $portal === PortalType::Installer ? $this->sunny : null;
        $this->actingAs(new AuthenticatedUser($this->createUser('someone@example.com', $portal, $role, business: $business)));

        $this->getJson($this->usersUrl())->assertForbidden();
        $this->postJson($this->usersUrl(), ['user_id' => $this->free->getId(), 'role' => 'staff'])->assertForbidden();
        $this->deleteJson($this->usersUrl($this->fitter))->assertForbidden();
        $this->postJson($this->usersUrl($this->fitter) . '/disable')->assertForbidden();
        $this->postJson($this->usersUrl($this->disabled) . '/enable')->assertForbidden();

        $this->clearIdentityMap();
        self::assertNotNull($this->app->make(UsersMapperInterface::class)->findActive((string) $this->fitter->getId()));
    }

    #[Test]
    public function guestsAreAskedToSignIn(): void
    {
        $this->getJson($this->usersUrl())->assertUnauthorized();
        $this->postJson($this->usersUrl($this->fitter) . '/disable')->assertUnauthorized();
    }

    private function actAsManager(RoleType $role, string $email = 'manager@icaal.example'): User
    {
        $manager = $this->createUser($email, PortalType::Management, $role);
        $this->actingAs(new AuthenticatedUser($manager));

        return $manager;
    }

    private function usersUrl(?User $user = null, ?Business $business = null): string
    {
        $url = '/api/management/businesses/' . ($business ?? $this->sunny)->getId() . '/users';

        return $user === null ? $url : "{$url}/{$user->getId()}";
    }

    private function assertInstallerOf(Business $business, User $user, RoleType $role): void
    {
        $permission = $this->app->make(UserPermissionsMapperInterface::class)->findForUserAndPortal($user, PortalType::Installer)
            ?? self::fail('No Installer access.');
        self::assertTrue($business->is($permission->getBusiness()));
        self::assertSame($role, $permission->roleType());
    }

    private function assertSignInFails(string $email): void
    {
        $this->app->make('auth')->forgetGuards();
        $this->postJson('/api/auth/login', ['email' => $email, 'password' => self::PASSWORD])->assertUnprocessable();
    }
}
