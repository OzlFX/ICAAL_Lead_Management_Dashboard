<?php

declare(strict_types=1);

namespace App\Doctrine;

use Doctrine\DBAL\Driver\AbstractSQLiteDriver\Middleware\EnableForeignKeys;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMSetup;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\PhpFilesAdapter;

/**
 * Builds the single Doctrine EntityManager from config/doctrine.php.
 *
 * Only DoctrineServiceProvider should call this. Application code receives
 * the EntityManager indirectly, through the mappers in app/Mappers.
 */
final class EntityManagerFactory
{
    private const string IN_MEMORY_PATH = ':memory:';

    public function __construct(
        private readonly string $basePath,
        private readonly SchemaAssetsFilter $schemaAssetsFilter,
    ) {
    }

    /**
     * @param array{
     *     connection: array<string, mixed>,
     *     entity_paths: list<string>,
     *     dev_mode: bool,
     *     cache_dir: string,
     * } $config
     */
    public function create(array $config): EntityManagerInterface
    {
        $ormConfig = ORMSetup::createAttributeMetadataConfig(
            paths: $config['entity_paths'],
            isDevMode: $config['dev_mode'],
            cache: $this->createCache($config['dev_mode'], $config['cache_dir']),
        );
        $ormConfig->enableNativeLazyObjects(true);
        $ormConfig->setSchemaAssetsFilter($this->schemaAssetsFilter);

        if ($this->isSqlite($config['connection'])) {
            // SQLite ignores FOREIGN KEY / ON DELETE CASCADE unless enabled
            // per connection.
            $ormConfig->setMiddlewares([new EnableForeignKeys()]);
        }

        $connection = DriverManager::getConnection(
            $this->connectionParameters($config['connection']),
            $ormConfig,
        );

        return new EntityManager($connection, $ormConfig);
    }

    /**
     * @param array<string, mixed> $connection
     */
    private function isSqlite(array $connection): bool
    {
        return in_array($connection['driver'] ?? null, ['pdo_sqlite', 'sqlite3'], true);
    }

    /**
     * Passing our own cache stops ORMSetup from probing for APCu, Memcached
     * or Redis servers that do not exist on a local machine.
     */
    private function createCache(bool $devMode, string $cacheDir): CacheItemPoolInterface
    {
        return $devMode
            ? new ArrayAdapter()
            : new PhpFilesAdapter('doctrine', 0, $cacheDir);
    }

    /**
     * @param array<string, mixed> $connection
     *
     * @return array<string, mixed>
     */
    private function connectionParameters(array $connection): array
    {
        $path = $connection['path'] ?? null;

        if (! is_string($path) || $path === '') {
            return $connection;
        }

        unset($connection['path']);

        if ($path === self::IN_MEMORY_PATH) {
            return [...$connection, 'memory' => true];
        }

        return [...$connection, 'path' => $this->resolvePath($path)];
    }

    private function resolvePath(string $path): string
    {
        $isAbsolute = str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;

        return $isAbsolute
            ? $path
            : $this->basePath . DIRECTORY_SEPARATOR . $path;
    }
}
