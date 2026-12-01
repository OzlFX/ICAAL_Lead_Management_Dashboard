<?php

declare(strict_types=1);

namespace App\Doctrine\Migrations;

use Doctrine\Migrations\Version\Comparator;
use Doctrine\Migrations\Version\Version;

/**
 * The order migrations run in, taken from config/doctrine.php →
 * migration_order.
 *
 * Migrations have plain descriptive names (e.g. CreateLeadsTable), so their
 * names say nothing about order. This list does. It replaces Doctrine's default
 * alphabetical ordering.
 */
final readonly class MigrationOrder implements Comparator
{
    /** @var array<string, int> class name => position */
    private array $positions;

    /**
     * @param list<class-string> $classes Fully-qualified migration classes, first to last.
     */
    public function __construct(array $classes)
    {
        $this->positions = array_flip(array_values($classes));
    }

    public function contains(string $class): bool
    {
        return isset($this->positions[$class]);
    }

    /**
     * Listed migrations in list order. Anything unlisted sorts after them,
     * alphabetically. The finder rejects unlisted migrations, so this is only
     * a safe fallback.
     */
    public function compare(Version $a, Version $b): int
    {
        $positionA = $this->positions[(string) $a] ?? null;
        $positionB = $this->positions[(string) $b] ?? null;

        return match (true) {
            $positionA !== null && $positionB !== null => $positionA <=> $positionB,
            $positionA !== null => -1,
            $positionB !== null => 1,
            default => strcmp((string) $a, (string) $b),
        };
    }
}
