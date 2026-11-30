<?php

declare(strict_types=1);

namespace App\Providers;

use App\Doctrine\EntityManagerFactory;
use App\Doctrine\SchemaAssetsFilter;
use Doctrine\ORM\EntityManagerInterface;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the one shared Doctrine EntityManager.
 *
 * Only classes in app/Mappers may depend on EntityManagerInterface.
 */
final class DoctrineServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            SchemaAssetsFilter::class,
            static fn (Application $app): SchemaAssetsFilter => new SchemaAssetsFilter(
                $app->make('config')->get('doctrine.ignored_tables', []),
            ),
        );

        $this->app->singleton(
            EntityManagerFactory::class,
            static fn (Application $app): EntityManagerFactory => new EntityManagerFactory(
                $app->basePath(),
                $app->make(SchemaAssetsFilter::class),
            ),
        );

        $this->app->singleton(
            EntityManagerInterface::class,
            static fn (Application $app): EntityManagerInterface => $app
                ->make(EntityManagerFactory::class)
                ->create($app->make('config')->get('doctrine')),
        );
    }
}
