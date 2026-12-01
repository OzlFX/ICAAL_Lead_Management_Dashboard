<?php

declare(strict_types=1);

namespace App\Auth;

use App\Entities\User;
use App\Entities\UserPermission;
use App\Enums\PortalType;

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
}
