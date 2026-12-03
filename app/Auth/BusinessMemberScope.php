<?php

declare(strict_types=1);

namespace App\Auth;

use App\Entities\User;
use App\Enums\Ability;
use App\Enums\PortalType;
use App\Enums\RoleType;

/**
 * Which of a business's users a manager may see and change on the Installers
 * page (each business's Users, in its details popup). Built from the
 * manager's Management permission, which must grant "manage-businesses".
 * UserService checks every member id against it.
 *
 * | Manager                | Sees (never Super Admins)  | May add, remove, disable and enable                         |
 * |------------------------|----------------------------|-------------------------------------------------------------|
 * | Management Super Admin | every user of the business | all of them except themselves                               |
 * | Management Admin       | every user of the business | those with no Management access (they're left to a Super Admin) |
 *
 * Only Admin and Staff can be given: Super Admins come only from `users:create`.
 */
final readonly class BusinessMemberScope
{
    /** Roles a user can be given in a business from the Installers page. */
    private const array ASSIGNABLE_ROLES = [RoleType::Admin, RoleType::Staff];

    private function __construct(
        public User $actor,
        public RoleType $role,
    ) {
    }

    /**
     * The scope of $session's user, or null if their Management permission
     * doesn't grant "manage-businesses".
     */
    public static function for(AuthSession $session): ?self
    {
        $permission = $session->permissionFor(PortalType::Management);

        if ($permission === null || ! Ability::ManageBusinesses->allows($permission)) {
            return null;
        }

        return new self($session->user, $permission->roleType());
    }

    public function canSee(UserAccount $member): bool
    {
        return ! $member->isSuperAdmin();
    }

    public function isSelf(UserAccount $member): bool
    {
        return $member->user->getId() === $this->actor->getId();
    }

    /**
     * Whether $account may be added to, removed from, disabled or enabled in
     * a business. A Management Admin may not touch accounts that also have
     * Management access: changing those is left to a Super Admin.
     */
    public function canManage(UserAccount $account): bool
    {
        if (! $this->canSee($account) || $this->isSelf($account)) {
            return false;
        }

        return $this->role === RoleType::SuperAdmin || ! $account->canAccess(PortalType::Management);
    }

    /**
     * @return list<RoleType>
     */
    public function assignableRoles(): array
    {
        return self::ASSIGNABLE_ROLES;
    }

    public function canAssignRole(RoleType $role): bool
    {
        return in_array($role, self::ASSIGNABLE_ROLES, true);
    }
}
