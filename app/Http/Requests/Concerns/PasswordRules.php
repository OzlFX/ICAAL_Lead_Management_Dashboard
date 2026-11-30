<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rules\Password;

/**
 * One definition of what a valid new password is, shared by every place a
 * password is set (reset form, users:create command).
 */
final class PasswordRules
{
    public const int MIN_LENGTH = 8;

    /**
     * @return list<mixed>
     */
    public static function forNewPassword(): array
    {
        return ['required', 'string', 'confirmed', Password::min(self::MIN_LENGTH)->letters()->numbers()];
    }
}
