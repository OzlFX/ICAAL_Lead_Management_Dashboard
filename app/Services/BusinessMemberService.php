<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\BusinessMemberScope;
use App\Auth\ManagedUser;
use App\Auth\PortalAccess;
use App\Auth\UserAccount;
use App\Contracts\Mappers\UserPermissionsMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Entities\Business;
use App\Entities\User;
use App\Entities\UserPermission;
use App\Enums\PortalType;
use App\Enums\RoleType;
use App\Exceptions\BusinessMemberException;
use App\Exceptions\EntityNotFoundException;
use App\Exceptions\UserAssignmentException;
use Illuminate\Auth\Access\AuthorizationException;
use LogicException;

/**
 * A business's users on the Installers page: the accounts whose Installer
 * permission is for that business. Managers list them, add users (by email,
 * choosing from accounts with Installer access and no business), remove
 * them from the business, and disable or enable their accounts.
 *
 * Every member id is checked against the manager's BusinessMemberScope:
 * - not one of the business's users, or a Super Admin: 404;
 * - one they may see but not change (themselves, or for a Management
 *   Admin an account that also has Management access): 403.
 *
 * Callers pass an active business (BusinessService::activeBusiness()).
 */
final readonly class BusinessMemberService
{
    public function __construct(
        private UsersMapperInterface $users,
        private UserPermissionsMapperInterface $permissions,
        private UserService $accounts,
        private ProfileService $profiles,
    ) {
    }

    /**
     * Everyone with Installer access to $business, disabled accounts
     * included, except Super Admins. By email.
     *
     * @return list<ManagedUser>
     */
    public function membersOf(BusinessMemberScope $scope, Business $business): array
    {
        /** @var array<string, list<UserPermission>> $byUser */
        $byUser = [];

        foreach ($this->permissions->findForMembersOf($business) as $permission) {
            $byUser[(string) $permission->getUser()->getId()][] = $permission;
        }

        $members = array_values(array_filter(
            array_map(static fn (array $permissions): UserAccount => new UserAccount($permissions[0]->getUser(), $permissions), $byUser),
            $scope->canSee(...),
        ));

        // One query for every member's profile.
        $profiles = $this->profiles->profilesOf(array_map(static fn (UserAccount $a): User => $a->user, $members));

        return array_map(
            static fn (UserAccount $account): ManagedUser => new ManagedUser(
                $account,
                $scope->canManage($account),
                $profiles[(string) $account->user->getId()] ?? null,
            ),
            $members,
        );
    }

    /**
     * The accounts the Add A User popup offers: active, Installer access
     * only, and not assigned to any business. Never Super Admins or the
     * manager themselves. By email.
     *
     * @return list<ManagedUser>
     */
    public function availableUsers(BusinessMemberScope $scope): array
    {
        $accounts = array_values(array_filter(
            array_map(
                static fn (UserPermission $p): UserAccount => new UserAccount($p->getUser(), [$p]),
                $this->permissions->findUnassignedInstallers(),
            ),
            $scope->canManage(...),
        ));
        $profiles = $this->profiles->profilesOf(array_map(static fn (UserAccount $a): User => $a->user, $accounts));

        return array_map(
            static fn (UserAccount $a): ManagedUser => new ManagedUser($a, true, $profiles[(string) $a->user->getId()] ?? null),
            $accounts,
        );
    }

    /**
     * Assigns available account $userId (see availableUsers()) to $business
     * as $role.
     *
     * @throws UserAssignmentException for a role other than Admin or Staff
     * @throws BusinessMemberException when $userId isn't an available account
     */
    public function addMember(BusinessMemberScope $scope, Business $business, string $userId, RoleType $role): ManagedUser
    {
        if (! $scope->canAssignRole($role)) {
            throw UserAssignmentException::role($role);
        }

        $user = $this->users->findActive($userId);
        $account = $user === null ? null : new UserAccount($user, $this->permissions->findForUser($user));

        if ($account === null || ! self::isUnassignedInstaller($account) || ! $scope->canManage($account)) {
            throw BusinessMemberException::notAvailable();
        }

        $account = $this->accounts->replaceAccess($account->user, [new PortalAccess(PortalType::Installer, $role, $business)]);

        return $this->managed($scope, $account);
    }

    /**
     * Takes the member out of $business. An account with only Installer
     * access keeps it, with no business (so it sees no leads), and can be
     * added to a business again from the Add A User list. An account that
     * also has Management access loses its Installer access.
     *
     * @throws EntityNotFoundException
     * @throws AuthorizationException
     */
    public function removeMember(BusinessMemberScope $scope, Business $business, string $userId): void
    {
        $member = $this->findManageable($scope, $business, $userId);
        $installer = $member->permissionFor(PortalType::Installer) ?? throw new LogicException('Members have Installer access.');

        $this->accounts->replaceAccess($member->user, array_values(array_map(
            static fn (UserPermission $p): PortalAccess => $p === $installer
                ? new PortalAccess(PortalType::Installer, $p->roleType())
                : new PortalAccess($p->portalType(), $p->roleType(), $p->getBusiness()),
            array_filter(
                $member->permissions,
                static fn (UserPermission $p): bool => $p !== $installer || $member->hasOnlyAccessTo(PortalType::Installer),
            ),
        )));
    }
    /**
     * Disables the member's account (soft delete): they can't sign in, but
     * stay one of the business's users and can be enabled again.
     *
     * @throws EntityNotFoundException
     * @throws AuthorizationException
     */
    public function disableMember(BusinessMemberScope $scope, Business $business, string $userId): ManagedUser
    {
        $member = $this->findManageable($scope, $business, $userId);

        if (! $member->user->isDeleted()) {
            $this->users->softDelete($member->user);
        }

        return $this->managed($scope, $member);
    }

    /**
     * Enables a disabled member's account again, with the password it had.
     *
     * @throws EntityNotFoundException
     * @throws AuthorizationException
     */
    public function enableMember(BusinessMemberScope $scope, Business $business, string $userId): ManagedUser
    {
        $member = $this->findManageable($scope, $business, $userId);

        if ($member->user->isDeleted()) {
            $member->user->restore();
            $this->users->update($member->user);
        }

        return $this->managed($scope, $member);
    }

    /**
     * @throws EntityNotFoundException unless $userId is one of $business's users the manager may see
     * @throws AuthorizationException when the manager may not change them
     */
    private function findManageable(BusinessMemberScope $scope, Business $business, string $userId): UserAccount
    {
        $user = $this->users->find($userId);
        $account = $user === null ? null : new UserAccount($user, $this->permissions->findForUser($user));

        if (
            $account === null
            || ! $business->is($account->permissionFor(PortalType::Installer)?->getBusiness())
            || ! $scope->canSee($account)
        ) {
            throw EntityNotFoundException::for(User::class, $userId);
        }

        if ($scope->isSelf($account)) {
            throw new AuthorizationException("You can't change your own account here.");
        }

        if (! $scope->canManage($account)) {
            throw new AuthorizationException('Only a Super Admin can change an account that also has Management access.');
        }

        return $account;
    }

    /**
     * Active Installer access, nothing else, and no business.
     */
    private static function isUnassignedInstaller(UserAccount $account): bool
    {
        return $account->hasOnlyAccessTo(PortalType::Installer)
            && $account->permissionFor(PortalType::Installer)?->getBusiness() === null;
    }

    private function managed(BusinessMemberScope $scope, UserAccount $account): ManagedUser
    {
        return new ManagedUser($account, $scope->canManage($account), $this->profiles->profileOf($account->user));
    }
}
