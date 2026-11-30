<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Each user type has exactly one portal. The enum value is stored in the
 * database and used as the portal's URL segment (e.g. /admin/home).
 *
 * Adding a type: add a case and a label(); the portal routes, middleware and
 * redirects all derive from the value.
 */
enum UserType: string
{
    case Admin = 'admin';
    case Client = 'client';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Client => 'Client',
        };
    }

    /**
     * Where this user type lands after signing in.
     */
    public function homePath(): string
    {
        return "/{$this->value}/home";
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
