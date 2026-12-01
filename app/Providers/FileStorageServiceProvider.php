<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Files\FileStorageInterface;
use App\Files\Drivers\LaravelDiskStorage;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

/**
 * Wires the file storage wrapper from config/files.php.
 */
final class FileStorageServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->when(LaravelDiskStorage::class)
            ->needs('$disk')
            ->giveConfig('files.disk', 'local');

        $this->app->singleton(FileStorageInterface::class, static function (Application $app): FileStorageInterface {
            $driver = (string) $app->make('config')->get('files.driver');
            $class = $app->make('config')->get("files.drivers.{$driver}");

            if (! is_string($class) || ! is_subclass_of($class, FileStorageInterface::class)) {
                throw new InvalidArgumentException(sprintf(
                    'File storage driver "%s" is not registered in config/files.php or does not implement %s.',
                    $driver,
                    FileStorageInterface::class,
                ));
            }

            return $app->make($class);
        });
    }
}
