<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\AuthenticatedUser;
use App\Auth\AuthSession;
use App\Auth\BusinessMemberScope;
use App\Auth\LeadScope;
use App\Auth\UserManagementScope;
use App\Entities\Business;
use App\Enums\Ability;
use App\Enums\PortalType;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use App\Contracts\Mappers\ProfilesMapperInterface;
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
        private ProfilesMapperInterface $profiles,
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

    /**
     * What the signed-in user may do on the Users page of $portal.
     *
     * @throws AuthenticationException
     * @throws AuthorizationException when they may not manage users there
     */
    public function userManagementScope(PortalType $portal): UserManagementScope
    {
        $session = $this->currentSession() ?? throw new AuthenticationException();

        return UserManagementScope::for($session, $portal)
            ?? throw new AuthorizationException("You don't have permission to manage users here.");
    }

    /**
     * The signed-in manager's scope over businesses' users (Installers page).
     *
     * @throws AuthenticationException
     * @throws AuthorizationException when they may not manage businesses
     */
    public function businessMemberScope(): BusinessMemberScope
    {
        $session = $this->currentSession() ?? throw new AuthenticationException();

        return BusinessMemberScope::for($session)
            ?? throw new AuthorizationException("You don't have permission to manage installers.");
    }

    /**
     * Which leads the signed-in user sees in $portal.
     *
     * @throws AuthenticationException
     * @throws AuthorizationException when they have no access to that portal
     */
    public function leadScope(PortalType $portal): LeadScope
    {
        $session = $this->currentSession() ?? throw new AuthenticationException();

        return LeadScope::for($session, $portal)
            ?? throw new AuthorizationException('You do not have access to this portal.');
    }

    /**
     * The signed-in user's own business, through an Installer permission
     * granting $needed: "view-own-business" to see its details,
     * "manage-own-business" (the default) to change its settings.
     *
     * @throws AuthenticationException
     * @throws AuthorizationException
     */
    public function ownBusiness(Ability $needed = Ability::ManageOwnBusiness): Business
    {
        $session = $this->currentSession() ?? throw new AuthenticationException();
        $permission = $session->permissionFor(PortalType::Installer);

        if ($permission === null || ! $needed->allows($permission)) {
            throw new AuthorizationException(
                $needed === Ability::ManageOwnBusiness
                    ? "You don't have permission to change this business's settings."
                    : "You don't have permission to see this business.",
            );
        }

        return $permission->getBusiness() ?? throw new AuthorizationException('Your account has no business.');
    }

    private function sessionFor(User $user): ?AuthSession
    {
        $permissions = $this->permissions->findForUser($user);

        return $permissions === []
            ? null
            : new AuthSession($user, $permissions, $this->profiles->findForUser($user));
    }

    private function rejectWithoutPortal(): never
    {
        $this->logout();

        throw NoPortalAccessException::create();
    }
}
