<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\User;

/**
 * Sole point of entry for reading and writing the "users" table.
 *
 * @extends MapperInterface<User>
 */
interface UsersMapperInterface extends MapperInterface
{
    public function findByEmail(string $email): ?User;

    public function emailExists(string $email): bool;

    public function insert(User $user): User;

    public function update(User $user): User;

    public function delete(User $user): void;
}
