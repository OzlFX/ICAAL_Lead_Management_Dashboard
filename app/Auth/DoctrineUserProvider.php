<?php

declare(strict_types=1);

namespace App\Auth;

use App\Contracts\Mappers\UsersMapperInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Hashing\Hasher;
use SensitiveParameter;

/**
 * Lets Laravel's session guard load users through UsersMapper, so
 * authentication follows the mapper-only database rule.
 */
final readonly class DoctrineUserProvider implements UserProvider
{
    public function __construct(
        private UsersMapperInterface $users,
        private Hasher $hasher,
    ) {
    }

    public function retrieveById($identifier): ?AuthenticatedUser
    {
        if (! is_string($identifier) || $identifier === '') {
            return null;
        }

        $user = $this->users->findActive($identifier);

        return $user === null ? null : new AuthenticatedUser($user);
    }

    public function retrieveByToken($identifier, #[SensitiveParameter] $token): ?AuthenticatedUser
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, #[SensitiveParameter] $token): void
    {
    }

    /**
     * @param array<string, mixed> $credentials
     */
    public function retrieveByCredentials(#[SensitiveParameter] array $credentials): ?AuthenticatedUser
    {
        $email = $credentials['email'] ?? null;

        if (! is_string($email) || $email === '') {
            return null;
        }

        $user = $this->users->findActiveByEmail($email);

        return $user === null ? null : new AuthenticatedUser($user);
    }

    /**
     * @param array<string, mixed> $credentials
     */
    public function validateCredentials(Authenticatable $user, #[SensitiveParameter] array $credentials): bool
    {
        $password = $credentials['password'] ?? null;

        return is_string($password) && $this->hasher->check($password, $user->getAuthPassword());
    }

    /**
     * Upgrades the stored hash when the hashing cost/algorithm has changed.
     *
     * @param array<string, mixed> $credentials
     */
    public function rehashPasswordIfRequired(
        Authenticatable $user,
        #[SensitiveParameter] array $credentials,
        bool $force = false,
    ): void {
        if (! $user instanceof AuthenticatedUser || ! is_string($credentials['password'] ?? null)) {
            return;
        }

        if (! $force && ! $this->hasher->needsRehash($user->getAuthPassword())) {
            return;
        }

        $entity = $user->entity();
        $entity->changePasswordHash($this->hasher->make($credentials['password']));
        $this->users->update($entity);
    }
}
