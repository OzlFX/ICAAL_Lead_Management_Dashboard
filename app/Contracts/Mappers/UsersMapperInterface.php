<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\User;

/**
 * Sole point of entry for reading and writing the "users" table.
 *
 * "Active" means not soft-deleted. Sign-in and password reset only ever see
 * active users.
 *
 * @extends MapperInterface<User>
 */
interface UsersMapperInterface extends MapperInterface
{
    public function findActive(string $id): ?User;

    public function findActiveByEmail(string $email): ?User;

    /**
     * Every active user, by email.
     *
     * @return list<User>
     */
    public function findAllActive(): array;

    public function findDeletedByEmail(string $email): ?User;

    /**
     * True for any user with this email, including soft-deleted ones (the
     * email column is unique).
     */
    public function emailExists(string $email): bool;

    public function insert(User $user): User;

    public function update(User $user): User;

    /**
     * Flags the user as deleted; the row is kept.
     */
    public function softDelete(User $user): User;

    /**
     * Removes the row for good, with its permissions and reset tokens.
     */
    public function delete(User $user): void;
}
