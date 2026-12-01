<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Super Admins can't remove themselves or change their own access, so they
 * can never lock themselves (or everyone) out of user management.
 */
final class OwnAccountException extends FieldErrorException
{
    public static function cannotRemove(): self
    {
        return new self('user', "You can't remove your own account.");
    }

    public static function cannotChangeAccess(): self
    {
        return new self('access', "You can't change your own portal access or role.");
    }
}
