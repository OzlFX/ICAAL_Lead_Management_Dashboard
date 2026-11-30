<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\UserType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class LoginTest extends DoctrineTestCase
{
    /**
     * @return array<string, array{UserType, string}>
     */
    public static function portals(): array
    {
        return [
            'admin' => [UserType::Admin, '/admin/home'],
            'client' => [UserType::Client, '/client/home'],
        ];
    }

    #[Test]
    #[DataProvider('portals')]
    public function usersAreSentToTheirOwnPortal(UserType $type, string $homePath): void
    {
        $this->createUser($type, 'person@example.com');

        $this->postJson('/api/auth/login', ['email' => 'Person@Example.com', 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.user.email', 'person@example.com')
            ->assertJsonPath('data.user.type', $type->value)
            ->assertJsonPath('data.portal.type', $type->value)
            ->assertJsonPath('data.portal.homePath', $homePath)
            ->assertJsonMissingPath('data.user.password');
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
        $this->createUser(UserType::Client);

        $this->getJson('/api/auth/session')->assertOk()->assertExactJson(['data' => null]);

        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => self::PASSWORD])->assertOk();

        $this->getJson('/api/auth/session')
            ->assertOk()
            ->assertJsonPath('data.portal.type', 'client');

        $this->postJson('/api/auth/logout')->assertNoContent();

        $this->assertGuest();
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
