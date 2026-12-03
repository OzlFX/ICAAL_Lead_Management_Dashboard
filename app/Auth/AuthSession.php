<?php

declare(strict_types=1);

namespace App\Auth;

use App\Entities\Profile;
use App\Entities\User;
use App\Entities\UserPermission;
use App\Enums\PortalType;
use InvalidArgumentException;

/**
 * The signed-in user and the portals they may use.
 *
 * Only exists for users with at least one portal: a user without portal
 * access is not considered signed in (see AuthService).
 */
final readonly class AuthSession extends UserAccount
{
    /**
     * @param non-empty-list<UserPermission> $permissions In portal id order.
     */
    public function __construct(
        User $user,
        array $permissions,
        public ?Profile $profile = null,
    ) {
        if ($permissions === []) {
            throw new InvalidArgumentException('A session needs at least one portal permission.');
        }

        parent::__construct($user, $permissions);
    }

    /**
     * The portal a user lands on after signing in: their first one.
     */
    public function defaultPortal(): PortalType
    {
        return $this->permissions[0]->portalType();
    }

}
