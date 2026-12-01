<?php

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\DBAL\Schema\AbstractAsset;

/**
 * Hides tables that have no entity (e.g. Doctrine Migrations' own version
 * table) from the ORM's schema tooling, so `orm:validate-schema` doesn't
 * report them.
 *
 * OFF by default and switched on only while an orm:* command runs (see
 * DoctrineConsoleServiceProvider). Doctrine Migrations must always see its
 * own table, so the safe default is "hide nothing".
 */
final class SchemaAssetsFilter
{
    private bool $enabled = false;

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

    public function enable(): void
    {
        $this->enabled = true;
    }
}
