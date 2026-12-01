<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\AuthenticatedUser;
use App\Auth\AuthSession;
use App\Contracts\Mappers\UserPermissionsMapperInterface;
use App\Entities\User;
use App\Exceptions\InvalidCredentialsException;
use App\Exceptions\NoPortalAccessException;
use Illuminate\Contracts\Auth\StatefulGuard;
use SensitiveParameter;

/**
 * Sign in / sign out / "who is signed in, and which portals may they use".
 *
 * Depends on Laravel's StatefulGuard contract, which in turn loads users
 * through DoctrineUserProvider → UsersMapper. Portal access comes from
 * UserPermissionsMapper.
 */
final readonly class AuthService
{
    public function __construct(
        private StatefulGuard $guard,
        private UserPermissionsMapperInterface $permissions,
    ) {
    }

    /**
     * @throws InvalidCredentialsException
     * @throws NoPortalAccessException
     */
    public function login(string $email, #[SensitiveParameter] string $password): AuthSession
    {
        if (! $this->guard->attempt(['email' => $email, 'password' => $password])) {
            throw InvalidCredentialsException::create();
        }

        $user = $this->currentUser() ?? throw InvalidCredentialsException::create();

        return $this->sessionFor($user) ?? $this->rejectWithoutPortal();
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

    /**
     * The signed-in user with their portals. A user who has lost access to
     * every portal is signed out and treated as a guest.
     */
    public function currentSession(): ?AuthSession
    {
        $user = $this->currentUser();

        if ($user === null) {
            return null;
        }

        $session = $this->sessionFor($user);

        if ($session === null) {
            $this->logout();
        }

        return $session;
    }

    private function sessionFor(User $user): ?AuthSession
    {
        $permissions = $this->permissions->findForUser($user);

        return $permissions === [] ? null : new AuthSession($user, $permissions);
    }

    private function rejectWithoutPortal(): never
    {
        $this->logout();

        throw NoPortalAccessException::create();
    }
}
