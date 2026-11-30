<?php

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\DBAL\Schema\AbstractAsset;

/**
 * Hides tables that have no entity (e.g. Doctrine Migrations' own version
 * table) from schema tooling such as orm:validate-schema.
 *
 * Doctrine Migrations must still see its table, so the filter is disabled
 * while a migrations:* command runs (see DoctrineConsoleServiceProvider).
 */
final class SchemaAssetsFilter
{
    private bool $enabled = true;

    /**
     * @param list<string> $ignoredTables
     */
    public function __construct(private readonly array $ignoredTables)
    {
    }

    public function __invoke(string|AbstractAsset $asset): bool
    {
        if (! $this->enabled) {
            return true;
        }

        $name = $asset instanceof AbstractAsset ? $asset->getName() : $asset;

        return ! in_array($name, $this->ignoredTables, true);
    }

    public function disable(): void
    {
        $this->enabled = false;
    }
}
