<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Login failed. One message for "no such user" and "wrong password", so the
 * response never reveals which email addresses have accounts.
 */
final class InvalidCredentialsException extends FieldErrorException
{
    public static function create(): self
    {
        return new self('email', 'These credentials do not match our records.');
    }
}
