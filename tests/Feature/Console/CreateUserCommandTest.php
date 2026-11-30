<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Contracts\Mappers\CaughtEmailsMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Enums\UserType;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class CreateUserCommandTest extends DoctrineTestCase
{
    #[Test]
    public function itCreatesAUserWhoCanSignIn(): void
    {
        $this->artisan('users:create', ['--name' => 'Jane Doe', '--email' => 'jane@example.com', '--type' => 'client'])
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->assertSuccessful();

        $user = $this->app->make(UsersMapperInterface::class)->findByEmail('jane@example.com');

        self::assertNotNull($user);
        self::assertSame(UserType::Client, $user->getType());
        self::assertNotSame(self::PASSWORD, $user->getPasswordHash());
        self::assertCount(1, $this->app->make(CaughtEmailsMapperInterface::class)->findAll(), 'Welcome email sent.');

        $this->postJson('/api/auth/login', ['email' => 'jane@example.com', 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.portal.homePath', '/client/home');
    }

    #[Test]
    public function itRejectsAWeakPassword(): void
    {
        $this->artisan('users:create', ['--name' => 'Jane', '--email' => 'jane@example.com', '--type' => 'admin'])
            ->expectsQuestion('Password', 'short')
            ->expectsQuestion('Confirm password', 'short')
            ->assertFailed();

        self::assertSame(0, $this->app->make(UsersMapperInterface::class)->count());
    }

    #[Test]
    public function itRejectsAnUnknownType(): void
    {
        $this->artisan('users:create', ['--name' => 'Jane', '--email' => 'jane@example.com', '--type' => 'boss'])
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->assertFailed();
    }

    #[Test]
    public function itRejectsADuplicateEmail(): void
    {
        $this->createUser(email: 'jane@example.com');

        $this->artisan('users:create', ['--name' => 'Jane', '--email' => 'jane@example.com', '--type' => 'admin'])
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->assertFailed();
    }
}
