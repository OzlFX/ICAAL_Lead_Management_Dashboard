<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Auth\AuthenticatedUser;
use App\Contracts\Mappers\CaughtEmailsMapperInterface;
use App\Contracts\Mappers\UserPermissionsMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\User;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class UserManagementTest extends DoctrineTestCase
{
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = $this->createUser('boss@example.com', PortalType::Management, RoleType::SuperAdmin);
    }

    /**
     * @return array<string, array{RoleType}>
     */
    public static function otherRoles(): array
    {
        return ['admin' => [RoleType::Admin], 'staff' => [RoleType::Staff]];
    }

    #[Test]
    #[DataProvider('otherRoles')]
    public function onlySuperAdminsCanManageUsers(RoleType $role): void
    {
        $this->actingAs(new AuthenticatedUser($this->createUser('someone@example.com', PortalType::Management, $role)));

        $this->getJson('/api/management/users')
            ->assertForbidden()
            ->assertJsonPath('redirectTo', '/management/home');
        $this->postJson('/api/management/users', $this->newUser())->assertForbidden();
        $this->deleteJson("/api/management/users/{$this->superAdmin->getId()}")->assertForbidden();
    }

    #[Test]
    public function installerSuperAdminsCantManageUsers(): void
    {
        $user = $this->createUser('mixed@example.com', PortalType::Management, RoleType::Staff);
        $this->grantPortal($user, PortalType::Installer, RoleType::SuperAdmin);
        $this->actingAs(new AuthenticatedUser($user));

        $this->getJson('/api/management/users')->assertForbidden();
        $this->getJson('/api/installer/users')->assertNotFound();
    }

    #[Test]
    public function installerOnlySuperAdminsAreKeptOutOfTheManagementPortal(): void
    {
        $this->actingAs(new AuthenticatedUser(
            $this->createUser('installer-boss@example.com', PortalType::Installer, RoleType::SuperAdmin),
        ));

        $this->getJson('/api/management/users')
            ->assertForbidden()
            ->assertJsonPath('redirectTo', '/installer/home');
    }

    #[Test]
    public function guestsAreAskedToSignIn(): void
    {
        $this->getJson('/api/management/users')->assertUnauthorized();
    }

    #[Test]
    public function superAdminsSeeEveryActiveUserWithTheirAccess(): void
    {
        $staff = $this->createUser('staff@example.com', PortalType::Installer, RoleType::Staff);
        $this->app->make(UsersMapperInterface::class)->softDelete($this->createUser('gone@example.com'));

        $this->actAsSuperAdmin()
            ->getJson('/api/management/users')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.email', 'boss@example.com')
            ->assertJsonPath('data.1.id', $staff->getId())
            ->assertJsonPath('data.1.portals.0.type', 'installer')
            ->assertJsonPath('data.1.portals.0.role.slug', 'staff')
            ->assertJsonPath('meta.portals.0.type', 'management')
            ->assertJsonPath('meta.roles.0.label', 'Super Admin');
    }

    #[Test]
    public function addingAUserGrantsAccessAndEmailsASetPasswordLink(): void
    {
        $this->actAsSuperAdmin()
            ->postJson('/api/management/users', $this->newUser('New@Example.com', [
                ['portal' => 'management', 'role' => 'admin'],
                ['portal' => 'installer', 'role' => 'staff'],
            ]))
            ->assertCreated()
            ->assertJsonPath('data.email', 'new@example.com')
            ->assertJsonPath('data.portals.0.role.label', 'Admin')
            ->assertJsonPath('data.portals.1.role.label', 'Staff');

        $email = $this->caughtEmails()->findLatest(1)[0];
        self::assertSame("You've been invited to the ICAAL Lead Management Dashboard", $email->getSubject());
        self::assertStringContainsString(
            'Admin access to the Management portal and Staff access to the Installer portal',
            $email->getTextBody(),
        );

        // The invited user can't sign in until they use the link…
        $this->postJson('/api/auth/logout');
        $this->postJson('/api/auth/login', ['email' => 'new@example.com', 'password' => self::PASSWORD])
            ->assertUnprocessable();

        // …and once they have, they can.
        self::assertSame(1, preg_match('/reset-password\?token=([a-f0-9]{64})&email=/', $email->getTextBody(), $m));
        $this->postJson('/api/auth/reset-password', [
            'token' => $m[1],
            'email' => 'new@example.com',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertOk();
        $this->postJson('/api/auth/login', ['email' => 'new@example.com', 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.portal.homePath', '/management/home');
    }

    #[Test]
    public function aDuplicateEmailIsRejected(): void
    {
        $this->actAsSuperAdmin()
            ->postJson('/api/management/users', $this->newUser('boss@example.com'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'A user with this email address already exists.');
    }

    #[Test]
    public function addingARemovedUserAgainRestoresThem(): void
    {
        $removed = $this->createUser('back@example.com', PortalType::Installer, RoleType::Staff);
        $this->app->make(UsersMapperInterface::class)->softDelete($removed);

        $this->actAsSuperAdmin()
            ->postJson('/api/management/users', $this->newUser('back@example.com', [
                ['portal' => 'management', 'role' => 'admin'],
            ]))
            ->assertCreated()
            ->assertJsonPath('data.id', $removed->getId())
            ->assertJsonCount(1, 'data.portals')
            ->assertJsonPath('data.portals.0.type', 'management');

        $this->clearIdentityMap();
        $restored = $this->app->make(UsersMapperInterface::class)->findActive((string) $removed->getId());
        self::assertNotNull($restored);
        self::assertNull($restored->getDeletedAt());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidNewUsers(): array
    {
        return [
            'no email' => [['email' => '', 'access' => [['portal' => 'management', 'role' => 'admin']]], 'email'],
            'no access' => [['email' => 'a@example.com', 'access' => []], 'access'],
            'unknown portal' => [['email' => 'a@example.com', 'access' => [['portal' => 'boss', 'role' => 'admin']]], 'access.0.portal'],
            'unknown role' => [['email' => 'a@example.com', 'access' => [['portal' => 'management', 'role' => 'boss']]], 'access.0.role'],
            'portal twice' => [[
                'email' => 'a@example.com',
                'access' => [['portal' => 'management', 'role' => 'admin'], ['portal' => 'management', 'role' => 'staff']],
            ], 'access.1.portal'],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[Test]
    #[DataProvider('invalidNewUsers')]
    public function invalidInputIsRejected(array $payload, string $field): void
    {
        $this->actAsSuperAdmin()
            ->postJson('/api/management/users', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field]);

        self::assertSame(1, $this->app->make(UsersMapperInterface::class)->count());
    }

    #[Test]
    public function accessCanBeChangedAddedAndTakenAway(): void
    {
        $user = $this->createUser('staff@example.com', PortalType::Management, RoleType::Staff);

        $this->actAsSuperAdmin()
            ->putJson("/api/management/users/{$user->getId()}/access", ['access' => [
                ['portal' => 'installer', 'role' => 'admin'],
            ]])
            ->assertOk()
            ->assertJsonCount(1, 'data.portals')
            ->assertJsonPath('data.portals.0.type', 'installer')
            ->assertJsonPath('data.portals.0.role.slug', 'admin');

        $this->putJson("/api/management/users/{$user->getId()}/access", ['access' => [
            ['portal' => 'management', 'role' => 'super-admin'],
            ['portal' => 'installer', 'role' => 'staff'],
        ]])
            ->assertOk()
            ->assertJsonPath('data.portals.0.role.slug', 'super-admin')
            ->assertJsonPath('data.portals.1.role.slug', 'staff');

        self::assertCount(2, $this->app->make(UserPermissionsMapperInterface::class)->findForUser($user));
    }

    #[Test]
    public function removingAUserStopsThemSigningIn(): void
    {
        $user = $this->createUser('leaving@example.com');

        $this->actAsSuperAdmin()
            ->deleteJson("/api/management/users/{$user->getId()}")
            ->assertNoContent();

        $this->clearIdentityMap();
        $stored = $this->app->make(UsersMapperInterface::class)->findOrFail((string) $user->getId());
        self::assertTrue($stored->isDeleted());
        self::assertNotNull($stored->getDeletedAt());

        $this->getJson('/api/management/users')->assertJsonCount(1, 'data');

        $this->postJson('/api/auth/logout');
        $this->postJson('/api/auth/login', ['email' => 'leaving@example.com', 'password' => self::PASSWORD])
            ->assertUnprocessable();
    }

    #[Test]
    public function superAdminsCantRemoveThemselvesOrChangeTheirOwnAccess(): void
    {
        $id = $this->superAdmin->getId();

        $this->actAsSuperAdmin()
            ->deleteJson("/api/management/users/{$id}")
            ->assertUnprocessable()
            ->assertJsonPath('errors.user.0', "You can't remove your own account.");

        $this->putJson("/api/management/users/{$id}/access", ['access' => [['portal' => 'installer', 'role' => 'staff']]])
            ->assertUnprocessable()
            ->assertJsonPath('errors.access.0', "You can't change your own portal access or role.");
    }

    #[Test]
    public function unknownUsersAreNotFound(): void
    {
        $this->actAsSuperAdmin()
            ->deleteJson('/api/management/users/00000000-0000-4000-8000-000000000000')
            ->assertNotFound();
    }

    private function actAsSuperAdmin(): self
    {
        return $this->actingAs(new AuthenticatedUser($this->superAdmin));
    }

    /**
     * @param list<array{portal: string, role: string}> $access
     *
     * @return array<string, mixed>
     */
    private function newUser(string $email = 'new@example.com', array $access = [['portal' => 'management', 'role' => 'staff']]): array
    {
        return ['email' => $email, 'access' => $access];
    }

    private function caughtEmails(): CaughtEmailsMapperInterface
    {
        return $this->app->make(CaughtEmailsMapperInterface::class);
    }
}
