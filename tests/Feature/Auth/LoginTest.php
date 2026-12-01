<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Contracts\Mappers\UsersMapperInterface;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class LoginTest extends DoctrineTestCase
{
    /**
     * @return array<string, array{PortalType, string}>
     */
    public static function portals(): array
    {
        return [
            'management' => [PortalType::Management, '/management/home'],
            'installer' => [PortalType::Installer, '/installer/home'],
        ];
    }

    #[Test]
    #[DataProvider('portals')]
    public function usersAreSentToTheirPortal(PortalType $portal, string $homePath): void
    {
        $user = $this->createUser('person@example.com', $portal, RoleType::Staff);

        $this->postJson('/api/auth/login', ['email' => 'Person@Example.com', 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->getId())
            ->assertJsonPath('data.user.email', 'person@example.com')
            ->assertJsonPath('data.portal.type', $portal->slug())
            ->assertJsonPath('data.portal.homePath', $homePath)
            ->assertJsonPath('data.portal.role.label', 'Staff')
            ->assertJsonCount(1, 'data.portals')
            ->assertJsonMissingPath('data.user.password');
    }

    #[Test]
    public function aUserWithSeveralPortalsGetsThemAllAndLandsOnTheFirst(): void
    {
        $user = $this->createUser(portal: PortalType::Installer, role: RoleType::Staff);
        $this->grantPortal($user, PortalType::Management, RoleType::SuperAdmin);

        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.portal.type', 'management')
            ->assertJsonPath('data.portals.0.type', 'management')
            ->assertJsonPath('data.portals.0.role.label', 'Super Admin')
            ->assertJsonPath('data.portals.1.type', 'installer')
            ->assertJsonPath('data.portals.1.role.label', 'Staff');
    }

    #[Test]
    public function aUserWithoutAnyPortalCannotSignIn(): void
    {
        $this->createUser(portal: null);

        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => self::PASSWORD])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', "Your account doesn't have access to any portal yet. Please contact an administrator.");

        $this->assertGuest();
    }

    #[Test]
    public function aDeletedUserCannotSignIn(): void
    {
        $user = $this->createUser();
        $this->app->make(UsersMapperInterface::class)->softDelete($user);

        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => self::PASSWORD])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'These credentials do not match our records.');

        $this->assertGuest();
    }

    #[Test]
    public function aWrongPasswordIsRejected(): void
    {
        $this->createUser();

        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'These credentials do not match our records.');

        $this->assertGuest();
    }

    #[Test]
    public function anUnknownEmailGetsTheSameError(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'nobody@example.com', 'password' => self::PASSWORD])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'These credentials do not match our records.');
    }

    #[Test]
    public function emailAndPasswordAreRequired(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    #[Test]
    public function theSessionEndpointReflectsSignInAndSignOut(): void
    {
        $this->createUser(portal: PortalType::Installer);

        $this->getJson('/api/auth/session')->assertOk()->assertExactJson(['data' => null]);

        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => self::PASSWORD])->assertOk();

        $this->getJson('/api/auth/session')
            ->assertOk()
            ->assertJsonPath('data.portal.type', 'installer');

        $this->postJson('/api/auth/logout')->assertNoContent();

        $this->assertGuest();
        $this->getJson('/api/auth/session')->assertExactJson(['data' => null]);
    }

    #[Test]
    public function aUserDeletedWhileSignedInIsSignedOut(): void
    {
        $user = $this->createUser();
        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => self::PASSWORD])->assertOk();

        $this->app->make(UsersMapperInterface::class)->softDelete($user);
        $this->clearIdentityMap();
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/auth/session')->assertExactJson(['data' => null]);
    }

    #[Test]
    public function logoutRequiresASignedInUser(): void
    {
        $this->postJson('/api/auth/logout')->assertUnauthorized();
    }

    #[Test]
    public function repeatedFailuresAreThrottled(): void
    {
        $this->createUser();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => 'wrong'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => self::PASSWORD])
            ->assertTooManyRequests();
    }
}
