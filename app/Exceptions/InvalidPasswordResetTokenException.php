<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * The reset link is unknown, expired, already used, or for another account.
 * One message for every case, so nothing is revealed about why.
 */
final class InvalidPasswordResetTokenException extends FieldErrorException
{
    public static function create(): self
    {
        return new self('token', 'This password reset link is invalid or has expired. Please request a new one.');
    }
}
