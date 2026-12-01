<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * The email and password were right, but the user has no portal to go to.
 */
final class NoPortalAccessException extends FieldErrorException
{
    public static function create(): self
    {
        return new self('email', "Your account doesn't have access to any portal yet. Please contact an administrator.");
    }
}
