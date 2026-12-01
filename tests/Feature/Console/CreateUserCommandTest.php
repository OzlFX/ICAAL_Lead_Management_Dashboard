<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Contracts\Mappers\CaughtEmailsMapperInterface;
use App\Contracts\Mappers\UserPermissionsMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Enums\PortalType;
use App\Enums\RoleType;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class CreateUserCommandTest extends DoctrineTestCase
{
    #[Test]
    public function itCreatesAUserWhoCanSignIn(): void
    {
        $this->artisan('users:create', ['--email' => 'jane@example.com', '--portal' => 'installer', '--role' => 'super-admin'])
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->assertSuccessful();

        $user = $this->app->make(UsersMapperInterface::class)->findActiveByEmail('jane@example.com');

        self::assertNotNull($user);
        self::assertNotSame(self::PASSWORD, $user->getPasswordHash());

        $permission = $this->app->make(UserPermissionsMapperInterface::class)
            ->findForUserAndPortal($user, PortalType::Installer);
        self::assertSame(RoleType::SuperAdmin, $permission?->roleType());

        $emails = $this->app->make(CaughtEmailsMapperInterface::class)->findAll();
        self::assertCount(1, $emails, 'Welcome email sent.');
        self::assertStringContainsString('Super Admin access to the Installer portal', $emails[0]->getTextBody());

        $this->postJson('/api/auth/login', ['email' => 'jane@example.com', 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.portal.homePath', '/installer/home');
    }

    #[Test]
    public function itRejectsAWeakPassword(): void
    {
        $this->artisan('users:create', ['--email' => 'jane@example.com', '--portal' => 'management', '--role' => 'admin'])
            ->expectsQuestion('Password', 'short')
            ->expectsQuestion('Confirm password', 'short')
            ->assertFailed();

        self::assertSame(0, $this->app->make(UsersMapperInterface::class)->count());
    }

    #[Test]
    public function itRejectsAnUnknownPortalOrRole(): void
    {
        $this->artisan('users:create', ['--email' => 'jane@example.com', '--portal' => 'boss', '--role' => 'admin'])
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->assertFailed();

        $this->artisan('users:create', ['--email' => 'jane@example.com', '--portal' => 'management', '--role' => 'boss'])
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->assertFailed();

        self::assertSame(0, $this->app->make(UsersMapperInterface::class)->count());
    }

    #[Test]
    public function itRejectsADuplicateEmail(): void
    {
        $this->createUser('jane@example.com');

        $this->artisan('users:create', ['--email' => 'jane@example.com', '--portal' => 'management', '--role' => 'admin'])
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->assertFailed();
    }
}
