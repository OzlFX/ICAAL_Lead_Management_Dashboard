<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\AuthenticatedUser;
use App\Entities\User;
use App\Exceptions\InvalidCredentialsException;
use Illuminate\Contracts\Auth\StatefulGuard;

/**
 * Sign in / sign out / "who is signed in".
 *
 * Depends on Laravel's StatefulGuard contract, which in turn loads users
 * through DoctrineUserProvider → UsersMapper.
 */
final readonly class AuthService
{
    public function __construct(private StatefulGuard $guard)
    {
    }

    /**
     * @throws InvalidCredentialsException
     */
    public function login(string $email, string $password): User
    {
        if (! $this->guard->attempt(['email' => $email, 'password' => $password])) {
            throw InvalidCredentialsException::create();
        }

        return $this->currentUser() ?? throw InvalidCredentialsException::create();
    }

    public function logout(): void
    {
        $this->guard->logout();
    }

    public function currentUser(): ?User
    {
        $user = $this->guard->user();

        return $user instanceof AuthenticatedUser ? $user->entity() : null;
    }
}
