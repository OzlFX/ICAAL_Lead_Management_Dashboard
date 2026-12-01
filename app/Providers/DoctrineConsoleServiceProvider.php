<?php

declare(strict_types=1);

namespace App\Providers;

use App\Doctrine\Migrations\ListedMigrationFinder;
use App\Doctrine\Migrations\MigrationOrder;
use App\Doctrine\SchemaAssetsFilter;
use Doctrine\Migrations\Configuration\EntityManager\ExistingEntityManager;
use Doctrine\Migrations\Configuration\Migration\ConfigurationArray;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\Finder\MigrationFinder;
use Doctrine\Migrations\Version\Comparator;
use Doctrine\Migrations\Tools\Console\Command as MigrationsCommand;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Console\Command as OrmCommand;
use Doctrine\ORM\Tools\Console\EntityManagerProvider\SingleManagerProvider;
use Illuminate\Console\Application as Artisan;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Console\Command\Command;

/**
 * Exposes Doctrine's own console commands through artisan, e.g.
 *   php artisan migrations:diff
 *   php artisan migrations:migrate
 *   php artisan orm:validate-schema
 *
 * Doctrine's commands are reused as-is rather than re-implemented (DRY).
 */
final class DoctrineConsoleServiceProvider extends ServiceProvider
{
    private const string ORM_PREFIX = 'orm:';

    /** @var list<class-string<MigrationsCommand\DoctrineCommand>> */
    private const array MIGRATION_COMMANDS = [
        MigrationsCommand\CurrentCommand::class,
        MigrationsCommand\DiffCommand::class,
        MigrationsCommand\DumpSchemaCommand::class,
        MigrationsCommand\ExecuteCommand::class,
        MigrationsCommand\GenerateCommand::class,
        MigrationsCommand\LatestCommand::class,
        MigrationsCommand\ListCommand::class,
        MigrationsCommand\MigrateCommand::class,
        MigrationsCommand\RollupCommand::class,
        MigrationsCommand\StatusCommand::class,
        MigrationsCommand\SyncMetadataCommand::class,
        MigrationsCommand\UpToDateCommand::class,
        MigrationsCommand\VersionCommand::class,
    ];

    /** @var list<class-string<OrmCommand\AbstractEntityManagerCommand>> */
    private const array ORM_COMMANDS = [
        OrmCommand\InfoCommand::class,
        OrmCommand\MappingDescribeCommand::class,
        OrmCommand\ValidateSchemaCommand::class,
    ];

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        Artisan::starting(function (Artisan $artisan): void {
            foreach ($this->doctrineCommands() as $command) {
                $artisan->addCommand($command);
            }
        });

        // Only the ORM's schema tools hide entity-less tables (e.g. the
        // migrations version table). Everything else, including migrations,
        // sees the whole database.
        $this->app->make('events')->listen(
            CommandStarting::class,
            function (CommandStarting $event): void {
                if (str_starts_with($event->command, self::ORM_PREFIX)) {
                    $this->app->make(SchemaAssetsFilter::class)->enable();
                }
            },
        );
    }

    /**
     * @return iterable<Command>
     */
    private function doctrineCommands(): iterable
    {
        $entityManager = $this->app->make(EntityManagerInterface::class);

        $config = $this->app->make('config');

        $dependencyFactory = DependencyFactory::fromEntityManager(
            new ConfigurationArray($config->get('doctrine.migrations')),
            new ExistingEntityManager($entityManager),
        );

        // Descriptively named migrations, run in the configured order rather
        // than Doctrine's default "Version*.php, alphabetical".
        $order = new MigrationOrder($config->get('doctrine.migration_order', []));
        $dependencyFactory->setService(Comparator::class, $order);
        $dependencyFactory->setService(MigrationFinder::class, new ListedMigrationFinder($order));

        foreach (self::MIGRATION_COMMANDS as $class) {
            yield new $class($dependencyFactory);
        }

        $managerProvider = new SingleManagerProvider($entityManager);

        foreach (self::ORM_COMMANDS as $class) {
            yield new $class($managerProvider);
        }
    }
}
