<?php

declare(strict_types=1);

namespace App\Mail\Messages\Concerns;

use App\Entities\UserPermission;

/**
 * "Admin access to the Management portal and Staff access to the Installer
 * portal", shared by the emails that tell users what they can open.
 */
trait DescribesPortalAccess
{
    /**
     * @param list<UserPermission> $permissions
     */
    private static function describeAccess(array $permissions): string
    {
        $parts = array_map(
            static fn (UserPermission $p): string => "{$p->roleType()->label()} access to the {$p->portalType()->label()} portal",
            $permissions,
        );

        return $parts === [] ? 'no portal access yet' : implode(' and ', $parts);
    }
}
