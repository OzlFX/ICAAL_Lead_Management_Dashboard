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

    /** Installers page (businesses: create, view, edit, archive, restore, and their users): Management Super Admins and Admins. */
    case ManageBusinesses = 'manage-businesses';

    /** Business settings page (their own business only): Installer (Super) Admins with a business. */
    case ManageOwnBusiness = 'manage-own-business';

    /** Assign leads to installer businesses (Leads page "Assign"): everyone in Management. */
    case AllocateLeads = 'allocate-leads';

    /** Create, edit and delete leads (Leads page "Add lead", "Edit", "Delete"): everyone in Management. */
    case ManageLeads = 'manage-leads';

    /**
     * Change lead statuses, to LeadStatusType::choicesIn() the portal:
     * everyone in Management (Rejected, Leads page "Reject"), and every
     * Installer role with a business (In Progress, Won, Lost on leads
     * allocated to it, Leads page "Update status").
     */
    case UpdateLeadStatus = 'update-lead-status';

    /** Add notes to leads allocated to their business (lead details popup): every Installer role with a business. */
    case AddLeadNotes = 'add-lead-notes';

    /**
     * See their own business's details (installer dashboard's business
     * card): every Installer role with a business. Changing them still
     * needs ManageOwnBusiness.
     */
    case ViewOwnBusiness = 'view-own-business';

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
            self::ManageBusinesses => $portal === PortalType::Management
                && ($role === RoleType::SuperAdmin || $role === RoleType::Admin),
            self::ManageOwnBusiness => $portal === PortalType::Installer
                && ($role === RoleType::SuperAdmin || $role === RoleType::Admin)
                && $permission->getBusiness() !== null,
            self::AllocateLeads, self::ManageLeads => $portal === PortalType::Management,
            self::UpdateLeadStatus => match ($portal) {
                PortalType::Management => true,
                PortalType::Installer => $permission->getBusiness() !== null,
            },
            self::AddLeadNotes, self::ViewOwnBusiness => $portal === PortalType::Installer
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
