<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * An uploaded file whose contents aren't what the field accepts.
 */
final class InvalidUploadException extends FieldErrorException
{
    public static function for(string $field, string $message): self
    {
        return new self($field, $message);
    }
}
