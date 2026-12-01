<?php

declare(strict_types=1);

namespace Tests\Unit\Mappers;

use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\User;
use App\Exceptions\EntityNotFoundException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class UsersMapperTest extends DoctrineTestCase
{
    private const string UUID_V4 = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    private UsersMapperInterface $users;

    protected function setUp(): void
    {
        parent::setUp();

        $this->users = $this->app->make(UsersMapperInterface::class);
    }

    #[Test]
    public function insertAssignsAUuidAndCreatedAtOnly(): void
    {
        $id = (string) $this->users->insert(new User('ada@example.com', 'hash'))->getId();
        $this->clearIdentityMap();

        self::assertMatchesRegularExpression(self::UUID_V4, $id);

        $row = $this->entityManager()->getConnection()->fetchAssociative(
            'SELECT created_at, updated_at, deleted, deleted_at FROM users WHERE id = ?',
            [$id],
        );
        self::assertNotNull($row['created_at']);
        self::assertNull($row['updated_at'], 'updated_at stays NULL until the first change.');
        self::assertSame(0, (int) $row['deleted'], 'deleted is false (0) by default.');
        self::assertNull($row['deleted_at']);
        self::assertFalse($this->users->findOrFail($id)->isDeleted());
    }

    #[Test]
    public function theDatabaseDefaultsDeletedToFalse(): void
    {
        // A row written without "deleted" (e.g. by hand) still gets false.
        $this->entityManager()->getConnection()->insert('users', [
            'id' => '00000000-0000-4000-8000-000000000001',
            'email' => 'raw@example.com',
            'password' => 'hash',
            'created_at' => '2026-01-01 00:00:00',
        ]);

        $user = $this->users->findActiveByEmail('raw@example.com');

        self::assertNotNull($user);
        self::assertFalse($user->isDeleted());
    }

    #[Test]
    public function updatedAtIsSetWhenTheUserChanges(): void
    {
        $user = $this->users->insert(new User('ada@example.com', 'hash'));
        $createdAt = $user->getCreatedAt();

        $this->users->update($user);
        self::assertNull($user->getUpdatedAt(), 'Saving without changes is not an update.');

        $user->changeEmail('ada.king@example.com');
        $this->users->update($user);
        $this->clearIdentityMap();

        $stored = $this->users->findOrFail((string) $user->getId());
        self::assertNotNull($stored->getUpdatedAt());
        // The column stores whole seconds.
        self::assertSame(
            $createdAt?->format('Y-m-d H:i:s'),
            $stored->getCreatedAt()?->format('Y-m-d H:i:s'),
            'created_at never changes.',
        );
    }

    #[Test]
    public function restoringAUserResetsTheDeletedColumns(): void
    {
        $user = $this->users->softDelete($this->users->insert(new User('ada@example.com', 'hash')));
        self::assertSame($user, $this->users->findDeletedByEmail('ADA@example.com'));

        $user->restore();
        $this->users->update($user);
        $this->clearIdentityMap();

        $restored = $this->users->findActive((string) $user->getId());
        self::assertNotNull($restored);
        self::assertFalse($restored->isDeleted());
        self::assertNull($restored->getDeletedAt());
        self::assertNull($this->users->findDeletedByEmail('ada@example.com'));
    }

    #[Test]
    public function findAllActiveSkipsDeletedUsers(): void
    {
        $this->users->insert(new User('b@example.com', 'hash'));
        $this->users->insert(new User('a@example.com', 'hash'));
        $this->users->softDelete($this->users->insert(new User('c@example.com', 'hash')));

        $emails = array_map(static fn (User $u): string => $u->getEmail(), $this->users->findAllActive());

        self::assertSame(['a@example.com', 'b@example.com'], $emails);
    }

    #[Test]
    public function everyUserGetsADifferentId(): void
    {
        $first = $this->users->insert(new User('first@example.com', 'hash'));
        $second = $this->users->insert(new User('second@example.com', 'hash'));

        self::assertNotSame($first->getId(), $second->getId());
    }

    #[Test]
    public function findReadsBackFromTheDatabase(): void
    {
        $id = (string) $this->users->insert(new User('ada@example.com', 'the-hash'))->getId();
        $this->clearIdentityMap();

        $found = $this->users->findActive($id);

        self::assertInstanceOf(User::class, $found);
        self::assertSame($id, $found->getId());
        self::assertSame('ada@example.com', $found->getEmail());
        self::assertSame('the-hash', $found->getPasswordHash());
    }

    #[Test]
    public function emailsAreNormalisedOnWriteAndLookUp(): void
    {
        $this->users->insert(new User('  Ada@Example.COM ', 'hash'));

        self::assertSame('ada@example.com', $this->users->findActiveByEmail('ADA@example.com')?->getEmail());
        self::assertTrue($this->users->emailExists('ada@EXAMPLE.com'));
        self::assertFalse($this->users->emailExists('someone@example.com'));
    }

    #[Test]
    public function softDeletedUsersAreHiddenFromActiveLookUps(): void
    {
        $user = $this->users->insert(new User('ada@example.com', 'hash'));
        $id = (string) $user->getId();

        $this->users->softDelete($user);
        $this->clearIdentityMap();

        self::assertNull($this->users->findActive($id));
        self::assertNull($this->users->findActiveByEmail('ada@example.com'));

        // The row is still there, flagged, and still owns its email address.
        $stored = $this->users->findOrFail($id);
        self::assertTrue($stored->isDeleted());
        self::assertNotNull($stored->getDeletedAt());
        self::assertTrue($this->users->emailExists('ada@example.com'));
    }

    #[Test]
    public function findOrFailThrowsForAMissingId(): void
    {
        $this->expectException(EntityNotFoundException::class);
        $this->expectExceptionMessage('User #00000000-0000-4000-8000-000000000000 was not found.');

        $this->users->findOrFail('00000000-0000-4000-8000-000000000000');
    }

    #[Test]
    public function updatePersistsChanges(): void
    {
        $user = $this->users->insert(new User('ada@example.com', 'hash'));
        $user->changeEmail('ada.king@example.com');
        $this->users->update($user);
        $this->clearIdentityMap();

        self::assertSame('ada.king@example.com', $this->users->findOrFail((string) $user->getId())->getEmail());
    }

    #[Test]
    public function deleteRemovesTheRow(): void
    {
        $user = $this->users->insert(new User('ada@example.com', 'hash'));
        $id = (string) $user->getId();

        $this->users->delete($user);

        self::assertNull($this->users->find($id));
        self::assertSame(0, $this->users->count());
    }

    #[Test]
    public function findAllReturnsEveryUserInCreationOrder(): void
    {
        $this->users->insert(new User('first@example.com', 'hash'));
        $this->users->insert(new User('second@example.com', 'hash'));

        $emails = array_map(static fn (User $u): string => $u->getEmail(), $this->users->findAll());

        self::assertSame(['first@example.com', 'second@example.com'], $emails);
        self::assertSame(2, $this->users->count());
    }
}
