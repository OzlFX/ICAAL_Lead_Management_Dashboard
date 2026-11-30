<?php

declare(strict_types=1);

namespace Tests\Unit\Mappers;

use App\Contracts\Mappers\PasswordResetTokensMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\PasswordResetToken;
use App\Enums\UserType;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class PasswordResetTokensMapperTest extends DoctrineTestCase
{
    private PasswordResetTokensMapperInterface $tokens;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tokens = $this->app->make(PasswordResetTokensMapperInterface::class);
    }

    #[Test]
    public function aTokenCanBeFoundByItsHash(): void
    {
        $user = $this->createUser();
        $this->tokens->insert(new PasswordResetToken($user, str_repeat('a', 64), new DateTimeImmutable('+1 hour')));
        $this->clearIdentityMap();

        $found = $this->tokens->findByTokenHash(str_repeat('a', 64));

        self::assertNotNull($found);
        self::assertSame($user->getId(), $found->getUser()->getId());
        self::assertNull($this->tokens->findByTokenHash(str_repeat('b', 64)));
    }

    #[Test]
    public function deleteForUserOnlyRemovesThatUsersTokens(): void
    {
        $ada = $this->createUser(email: 'ada@example.com');
        $bob = $this->createUser(UserType::Client, 'bob@example.com');

        $this->tokens->insert(new PasswordResetToken($ada, str_repeat('a', 64), new DateTimeImmutable('+1 hour')));
        $this->tokens->insert(new PasswordResetToken($ada, str_repeat('b', 64), new DateTimeImmutable('+1 hour')));
        $this->tokens->insert(new PasswordResetToken($bob, str_repeat('c', 64), new DateTimeImmutable('+1 hour')));

        self::assertSame(2, $this->tokens->deleteForUser($ada));
        self::assertSame(1, $this->tokens->count());
        self::assertNotNull($this->tokens->findByTokenHash(str_repeat('c', 64)));
    }

    #[Test]
    public function deletingAUserDeletesTheirTokens(): void
    {
        $user = $this->createUser();
        $this->tokens->insert(new PasswordResetToken($user, str_repeat('a', 64), new DateTimeImmutable('+1 hour')));

        $this->app->make(UsersMapperInterface::class)->delete($user);
        $this->clearIdentityMap();

        self::assertSame(0, $this->tokens->count(), 'ON DELETE CASCADE needs SQLite foreign keys enabled.');
    }

    #[Test]
    public function expiryIsCheckedAgainstTheGivenTime(): void
    {
        $token = new PasswordResetToken($this->createUser(), str_repeat('a', 64), new DateTimeImmutable('2030-01-01 12:00'));

        self::assertFalse($token->isExpired(new DateTimeImmutable('2030-01-01 11:59')));
        self::assertTrue($token->isExpired(new DateTimeImmutable('2030-01-01 12:00')));
    }
}
