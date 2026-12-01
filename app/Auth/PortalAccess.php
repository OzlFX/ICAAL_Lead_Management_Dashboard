<?php

declare(strict_types=1);

namespace App\Auth;

use App\Enums\PortalType;
use App\Enums\RoleType;

/**
 * "May use this portal, with this role": the input side of a UserPermission
 * row, used when creating users or changing their access.
 */
final readonly class PortalAccess
{
    public function __construct(
        public PortalType $portal,
        public RoleType $role,
    ) {
    }
}
