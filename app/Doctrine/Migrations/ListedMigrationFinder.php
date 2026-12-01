<?php

declare(strict_types=1);

namespace App\Doctrine\Migrations;

use Doctrine\Migrations\AbstractMigration;
use Doctrine\Migrations\Finder\Finder;
use RuntimeException;

/**
 * Finds every migration class in the migrations directory, whatever its file
 * name. Doctrine's own finders only accept files named Version*.php.
 *
 * Every migration found must be listed in config/doctrine.php →
 * migration_order. Otherwise this fails loudly, so a migration can never run
 * in an unintended order or be silently skipped.
 */
final class ListedMigrationFinder extends Finder
{
    public function __construct(private readonly MigrationOrder $order)
    {
    }

    /**
     * @return list<class-string<AbstractMigration>>
     */
    public function findMigrations(string $directory, ?string $namespace = null): array
    {
        $files = glob($this->getRealPath($directory) . DIRECTORY_SEPARATOR . '*.php') ?: [];

        $migrations = array_values(array_filter(
            $this->loadMigrations($files, $namespace),
            static fn (string $class): bool => is_subclass_of($class, AbstractMigration::class),
        ));

        $unlisted = array_values(array_filter(
            $migrations,
            fn (string $class): bool => ! $this->order->contains($class),
        ));

        if ($unlisted !== []) {
            throw new RuntimeException(sprintf(
                "These migrations are not in config/doctrine.php → migration_order: %s.\n"
                . 'Give each a descriptive name (file and class), then add it to the end of that list.',
                implode(', ', $unlisted),
            ));
        }

        return $migrations;
    }
}
