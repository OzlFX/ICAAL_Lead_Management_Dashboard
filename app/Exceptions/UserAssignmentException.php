<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\PortalType;
use App\Enums\RoleType;

/**
 * The manager asked for a portal, role or business they aren't allowed to
 * give out (checked on the server by UserService + UserManagementScope).
 */
final class UserAssignmentException extends FieldErrorException
{
    public static function portal(PortalType $portal): self
    {
        return new self('portal', "You can't give access to the {$portal->label()} portal.");
    }

    public static function role(RoleType $role): self
    {
        return new self('role', "You can't give the {$role->label()} role.");
    }

    public static function businessRequired(): self
    {
        return new self('business_id', 'Choose the business this installer works for.');
    }

    public static function unknownBusiness(): self
    {
        return new self('business_id', 'That business does not exist.');
    }

    public static function otherBusiness(): self
    {
        return new self('business_id', 'You can only add users to your own business.');
    }
}
