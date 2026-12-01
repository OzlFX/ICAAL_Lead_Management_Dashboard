<?php

declare(strict_types=1);

namespace App\Enums;

use App\Entities\UserPermission;

/**
 * What a portal permission (portal + role [+ business]) lets its holder do.
 * The ONE place these rules live:
 *
 * - routes use them through the "portal.can:{portal},{ability}" middleware;
 * - the session API sends each portal's abilities to the frontend, which only
 *   uses them to decide what to show (the server still checks every request).
 *
 * Which records a holder may touch is decided by scope classes such as
 * App\Auth\UserManagementScope.
 */
enum Ability: string
{
    /** Users page: Management Super Admins/Admins, Installer Admins with a business. */
    case ManageUsers = 'manage-users';

    /** Businesses page: Management Super Admins. */
    case ManageBusinesses = 'manage-businesses';

    /** Business settings page (their own business only): Installer (Super) Admins with a business. */
    case ManageOwnBusiness = 'manage-own-business';

    public function allows(UserPermission $permission): bool
    {
        $portal = $permission->portalType();
        $role = $permission->roleType();

        return match ($this) {
            self::ManageUsers => match ($portal) {
                PortalType::Management => $role === RoleType::SuperAdmin || $role === RoleType::Admin,
                PortalType::Installer => ($role === RoleType::SuperAdmin || $role === RoleType::Admin)
                    && $permission->getBusiness() !== null,
            },
            self::ManageBusinesses => $portal === PortalType::Management && $role === RoleType::SuperAdmin,
            self::ManageOwnBusiness => $portal === PortalType::Installer
                && ($role === RoleType::SuperAdmin || $role === RoleType::Admin)
                && $permission->getBusiness() !== null,
        };
    }

    /**
     * @return list<self>
     */
    public static function grantedBy(UserPermission $permission): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $ability): bool => $ability->allows($permission),
        ));
    }
}
