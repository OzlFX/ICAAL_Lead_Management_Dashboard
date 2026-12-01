<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * A dropdown value that doesn't match a real option (e.g. an unknown home
 * improvement id). Checked through a mapper, not an "exists:" rule.
 */
final class InvalidChoiceException extends FieldErrorException
{
    public static function for(string $field, string $message): self
    {
        return new self($field, $message);
    }
}
