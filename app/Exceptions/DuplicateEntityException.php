<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Thrown when a write would break a uniqueness rule.
 */
final class DuplicateEntityException extends FieldErrorException
{
    public static function forField(string $field, string $message): self
    {
        return new self($field, $message);
    }
}
