<?php

declare(strict_types=1);

namespace Tests\Unit\Mappers;

use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\User;
use App\Enums\UserType;
use App\Exceptions\EntityNotFoundException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class UsersMapperTest extends DoctrineTestCase
{
    private UsersMapperInterface $users;

    protected function setUp(): void
    {
        parent::setUp();

        $this->users = $this->app->make(UsersMapperInterface::class);
    }

    #[Test]
    public function insertAssignsAnIdAndTimestamps(): void
    {
        $user = $this->users->insert(new User('Ada Lovelace', 'ada@example.com', 'hash', UserType::Client));

        self::assertNotNull($user->getId());
        self::assertNotNull($user->getCreatedAt());
        self::assertNotNull($user->getUpdatedAt());
    }

    #[Test]
    public function findReadsBackFromTheDatabase(): void
    {
        $id = $this->users->insert(new User('Ada Lovelace', 'ada@example.com', 'hash', UserType::Client))->getId();
        $this->clearIdentityMap();

        $found = $this->users->find($id);

        self::assertInstanceOf(User::class, $found);
        self::assertSame('Ada Lovelace', $found->getName());
    }

    #[Test]
    public function emailsAreNormalisedOnWriteAndLookUp(): void
    {
        $this->users->insert(new User('Ada', '  Ada@Example.COM ', 'hash', UserType::Client));

        self::assertSame('ada@example.com', $this->users->findByEmail('ADA@example.com')?->getEmail());
        self::assertTrue($this->users->emailExists('ada@EXAMPLE.com'));
        self::assertFalse($this->users->emailExists('someone@example.com'));
    }

    #[Test]
    public function findOrFailThrowsForAMissingId(): void
    {
        $this->expectException(EntityNotFoundException::class);
        $this->expectExceptionMessage('User #999 was not found.');

        $this->users->findOrFail(999);
    }

    #[Test]
    public function updatePersistsChanges(): void
    {
        $user = $this->users->insert(new User('Ada', 'ada@example.com', 'hash', UserType::Client));
        $user->rename('Ada King');
        $this->users->update($user);
        $this->clearIdentityMap();

        self::assertSame('Ada King', $this->users->findOrFail($user->getId())->getName());
    }

    #[Test]
    public function deleteRemovesTheRow(): void
    {
        $user = $this->users->insert(new User('Ada', 'ada@example.com', 'hash', UserType::Client));
        $id = $user->getId();

        $this->users->delete($user);

        self::assertNull($this->users->find($id));
        self::assertSame(0, $this->users->count());
    }

    #[Test]
    public function findAllReturnsEveryUserInIdOrder(): void
    {
        $this->users->insert(new User('First', 'first@example.com', 'hash', UserType::Client));
        $this->users->insert(new User('Second', 'second@example.com', 'hash', UserType::Client));

        $names = array_map(static fn (User $u): string => $u->getName(), $this->users->findAll());

        self::assertSame(['First', 'Second'], $names);
        self::assertSame(2, $this->users->count());
    }

    #[Test]
    public function passwordHashAndTypeAreStored(): void
    {
        $id = $this->users->insert(new User('Ada', 'ada@example.com', 'the-hash', UserType::Admin))->getId();
        $this->clearIdentityMap();

        $user = $this->users->findOrFail($id);

        self::assertSame('the-hash', $user->getPasswordHash());
        self::assertSame(UserType::Admin, $user->getType());
    }
}
