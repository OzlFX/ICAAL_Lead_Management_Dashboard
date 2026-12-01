<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PortalType;
use App\Enums\RoleType;

/**
 * What the Add user / Edit user popup sends: one portal (radio button), a
 * role in it, and the business for Installer users. Built by SaveUserRequest
 * and checked against the manager's scope by UserService.
 */
final readonly class UserDetails
{
    public function __construct(
        public string $email,
        public PortalType $portal,
        public RoleType $role,
        public ?string $businessId,
    ) {
    }
}
