<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\User;

/**
 * @extends AbstractMapper<User>
 */
final class UsersMapper extends AbstractMapper implements UsersMapperInterface
{
    protected function entityClass(): string
    {
        return User::class;
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => User::normaliseEmail($email)]);
    }

    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    public function insert(User $user): User
    {
        $this->save($user);

        return $user;
    }

    public function update(User $user): User
    {
        $this->save($user);

        return $user;
    }

    public function delete(User $user): void
    {
        $this->remove($user);
    }
}
