<?php

declare(strict_types=1);

namespace App\Auth;

/**
 * A user as seen by a manager on the Users page: their account, and whether
 * this manager may change or remove them (decided by UserManagementScope).
 */
final readonly class ManagedUser
{
    public function __construct(
        public UserAccount $account,
        public bool $canManage,
    ) {
    }
}
