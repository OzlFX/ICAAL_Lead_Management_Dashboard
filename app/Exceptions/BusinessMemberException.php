<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * The account chosen in the Add A User popup (Installers page) isn't one
 * that can be added: it must be active, have only Installer access and no
 * business, and be one the manager may change (checked on the server by
 * BusinessMemberService + BusinessMemberScope). Renders as a 422 on the
 * "user_id" field.
 */
final class BusinessMemberException extends FieldErrorException
{
    public static function notAvailable(): self
    {
        return new self('user_id', 'Choose a user from the list.');
    }
}
