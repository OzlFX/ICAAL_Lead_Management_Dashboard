<?php

declare(strict_types=1);

namespace App\Auth;

use App\Entities\Profile;

/**
 * A user as seen by a manager on the Users page: their account, their
 * profile (name, phone; null if they have none), and whether this manager
 * may change or remove them (decided by UserManagementScope).
 */
final readonly class ManagedUser
{
    public function __construct(
        public UserAccount $account,
        public bool $canManage,
        public ?Profile $profile = null,
    ) {
    }
}
