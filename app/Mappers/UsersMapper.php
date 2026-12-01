<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\User;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends AbstractMapper<User>
 */
final class UsersMapper extends AbstractMapper implements UsersMapperInterface
{
    protected function entityClass(): string
    {
        return User::class;
    }

    protected function defaultOrder(): array
    {
        // UUIDs are random, so order by creation instead of id.
        return ['createdAt' => 'ASC', 'email' => 'ASC'];
    }

    public function findActive(string $id): ?User
    {
        /** @var User|null */
        return $this->active()
            ->andWhere('u.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findActiveByEmail(string $email): ?User
    {
        /** @var User|null */
        return $this->active()
            ->andWhere('u.email = :email')
            ->setParameter('email', User::normaliseEmail($email))
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAllActive(): array
    {
        /** @var list<User> */
        return $this->active()
            ->orderBy('u.email', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findDeletedByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => User::normaliseEmail($email), 'deleted' => true]);
    }

    public function emailExists(string $email): bool
    {
        return $this->findOneBy(['email' => User::normaliseEmail($email)]) !== null;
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

    public function softDelete(User $user): User
    {
        $user->markDeleted();
        $this->save($user);

        return $user;
    }

    public function delete(User $user): void
    {
        $this->remove($user);
    }

    /**
     * Users that are not soft-deleted.
     */
    private function active(): QueryBuilder
    {
        return $this->select('u')->where('u.deleted = false');
    }
}
