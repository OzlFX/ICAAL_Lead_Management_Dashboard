<?php

declare(strict_types=1);

namespace App\Auth;

use App\Entities\User;
use App\Entities\UserPermission;
use App\Enums\PortalType;
use App\Enums\RoleType;

/**
 * A user and the portals they may use (one UserPermission each, possibly
 * none). AuthSession extends this for the signed-in user.
 */
readonly class UserAccount
{
    /**
     * @param list<UserPermission> $permissions In portal id order.
     */
    public function __construct(
        public User $user,
        public array $permissions,
    ) {
    }

    public function permissionFor(PortalType $portal): ?UserPermission
    {
        foreach ($this->permissions as $permission) {
            if ($permission->portalType() === $portal) {
                return $permission;
            }
        }

        return null;
    }

    public function canAccess(PortalType $portal): bool
    {
        return $this->permissionFor($portal) !== null;
    }

    /**
     * There is at least one permission, and every one is for $portal.
     */
    public function hasOnlyAccessTo(PortalType $portal): bool
    {
        if ($this->permissions === []) {
            return false;
        }

        foreach ($this->permissions as $permission) {
            if ($permission->portalType() !== $portal) {
                return false;
            }
        }

        return true;
    }

    /**
     * Super Admin in any portal. Such accounts are never shown to managers.
     */
    public function isSuperAdmin(): bool
    {
        foreach ($this->permissions as $permission) {
            if ($permission->roleType() === RoleType::SuperAdmin) {
                return true;
            }
        }

        return false;
    }
}
