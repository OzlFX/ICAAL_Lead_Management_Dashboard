<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The roles, by their id in the "roles" table. Values MUST match the rows
 * seeded by migrations (checked by MigrationsTest).
 *
 * Adding a role: a migration that inserts the row, then a case here with a
 * label() and slug().
 */
enum RoleType: int
{
    case SuperAdmin = 1;
    case Admin = 2;
    case Staff = 3;

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::Staff => 'Staff',
        };
    }

    /**
     * Short name for the command line, e.g. --role=super-admin.
     */
    public function slug(): string
    {
        return match ($this) {
            self::SuperAdmin => 'super-admin',
            self::Admin => 'admin',
            self::Staff => 'staff',
        };
    }

    public static function fromSlug(string $slug): ?self
    {
        foreach (self::cases() as $role) {
            if ($role->slug() === $slug) {
                return $role;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_map(static fn (self $role): string => $role->slug(), self::cases());
    }
}
