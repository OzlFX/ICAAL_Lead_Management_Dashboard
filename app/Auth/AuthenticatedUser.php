<?php

declare(strict_types=1);

namespace App\Auth;

use App\Entities\User;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Adapter between Laravel's auth system and the User entity.
 *
 * Keeps the entity free of framework interfaces: Laravel's guard sees this
 * wrapper, and application code gets the entity back via entity().
 */
final readonly class AuthenticatedUser implements Authenticatable
{
    public function __construct(private User $user)
    {
    }

    public function entity(): User
    {
        return $this->user;
    }

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    /**
     * The user's UUID, stored in the session.
     */
    public function getAuthIdentifier(): ?string
    {
        return $this->user->getId();
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function getAuthPassword(): string
    {
        return $this->user->getPasswordHash();
    }

    /**
     * "Remember me" is not offered, so there is no remember token.
     */
    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void
    {
    }

    public function getRememberTokenName(): string
    {
        return '';
    }
}
