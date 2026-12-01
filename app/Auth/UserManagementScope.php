<?php

declare(strict_types=1);

namespace App\Auth;

use App\Entities\Business;
use App\Entities\User;
use App\Enums\Ability;
use App\Enums\PortalType;
use App\Enums\RoleType;

/**
 * Which users a manager may see and change, from the portal they are
 * working in. Every user-management request goes through this, so the rules
 * are enforced on the server for each record, not just by hiding UI.
 *
 * | Manager                 | Sees                          | May change                              |
 * |-------------------------|-------------------------------|-----------------------------------------|
 * | Management Super Admin  | everyone                      | everyone but Super Admins and themselves |
 * | Management Admin        | everyone                      | Management-only Admin/Staff users        |
 * | Installer (Super) Admin | users of their own business   | those users (Installer-only)             |
 *
 * Nobody can hand out the Super Admin role here (only `users:create`).
 */
final readonly class UserManagementScope
{
    /** Roles that can be given from the Users page. */
    private const array ASSIGNABLE_ROLES = [RoleType::Admin, RoleType::Staff];

    private function __construct(
        public User $actor,
        public PortalType $portal,
        public RoleType $role,
        public ?Business $business,
    ) {
    }

    /**
     * The scope of $session's user when managing users from $portal, or null
     * if they may not manage users there.
     */
    public static function for(AuthSession $session, PortalType $portal): ?self
    {
        $permission = $session->permissionFor($portal);

        if ($permission === null || ! Ability::ManageUsers->allows($permission)) {
            return null;
        }

        return new self($session->user, $portal, $permission->roleType(), $permission->getBusiness());
    }

    public function isSuperAdmin(): bool
    {
        return $this->portal === PortalType::Management && $this->role === RoleType::SuperAdmin;
    }

    public function canSee(UserAccount $target): bool
    {
        return match ($this->portal) {
            PortalType::Management => true,
            PortalType::Installer => $this->belongsToOwnBusiness($target),
        };
    }

    public function isSelf(UserAccount $target): bool
    {
        return $target->user->getId() === $this->actor->getId();
    }

    public function canManage(UserAccount $target): bool
    {
        if (! $this->canSee($target) || $this->isSelf($target) || self::isAnySuperAdmin($target)) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        // Everyone else may only change users whose every portal is one they
        // can give out themselves.
        foreach ($target->permissions as $permission) {
            if (! in_array($permission->portalType(), $this->assignablePortals(), true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<PortalType>
     */
    public function assignablePortals(): array
    {
        if ($this->isSuperAdmin()) {
            return PortalType::cases();
        }

        return [$this->portal];
    }

    /**
     * @return list<RoleType>
     */
    public function assignableRoles(): array
    {
        return self::ASSIGNABLE_ROLES;
    }

    public function canAssignPortal(PortalType $portal): bool
    {
        return in_array($portal, $this->assignablePortals(), true);
    }

    public function canAssignRole(RoleType $role): bool
    {
        return in_array($role, $this->assignableRoles(), true);
    }

    /**
     * Installer managers can only put users in their own business.
     */
    public function fixedBusiness(): ?Business
    {
        return $this->portal === PortalType::Installer ? $this->business : null;
    }

    /**
     * Every permission of $target is Installer access to this manager's
     * business (and there is at least one).
     */
    private function belongsToOwnBusiness(UserAccount $target): bool
    {
        if ($this->business === null || $target->permissions === []) {
            return false;
        }

        foreach ($target->permissions as $permission) {
            if ($permission->portalType() !== PortalType::Installer || ! $this->business->is($permission->getBusiness())) {
                return false;
            }
        }

        return true;
    }

    private static function isAnySuperAdmin(UserAccount $target): bool
    {
        foreach ($target->permissions as $permission) {
            if ($permission->roleType() === RoleType::SuperAdmin) {
                return true;
            }
        }

        return false;
    }
}
