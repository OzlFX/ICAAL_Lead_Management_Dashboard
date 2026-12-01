<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The portals, by their id in the "portals" table. Values MUST match the rows
 * seeded by migrations (checked by MigrationsTest).
 *
 * The slug is the portal's URL segment: /management/home in the browser,
 * /api/management/... on the server. Portal routes, middleware and redirects
 * all derive from this enum.
 *
 * Adding a portal: a migration that inserts the row, then a case here with a
 * label() and slug().
 */
enum PortalType: int
{
    case Management = 1;
    case Installer = 2;

    public function label(): string
    {
        return match ($this) {
            self::Management => 'Management',
            self::Installer => 'Installer',
        };
    }

    public function slug(): string
    {
        return match ($this) {
            self::Management => 'management',
            self::Installer => 'installer',
        };
    }

    /**
     * Where a user lands in this portal after signing in.
     */
    public function homePath(): string
    {
        return "/{$this->slug()}/home";
    }

    public static function fromSlug(string $slug): ?self
    {
        foreach (self::cases() as $portal) {
            if ($portal->slug() === $slug) {
                return $portal;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_map(static fn (self $portal): string => $portal->slug(), self::cases());
    }
}
