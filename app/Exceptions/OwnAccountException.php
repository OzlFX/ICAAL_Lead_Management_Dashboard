<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Managers can't remove or edit their own account from the Users page, so
 * they can never lock themselves (or everyone) out of user management.
 */
final class OwnAccountException extends FieldErrorException
{
    public static function cannotRemove(): self
    {
        return new self('user', "You can't remove your own account.");
    }

    public static function cannotEdit(): self
    {
        return new self('user', "You can't edit your own account here.");
    }
}
