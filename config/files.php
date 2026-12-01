<?php

declare(strict_types=1);

use App\Files\Drivers\LaravelDiskStorage;

return [

    /*
    |--------------------------------------------------------------------------
    | File storage driver
    |--------------------------------------------------------------------------
    |
    | Which class sits behind App\Contracts\Files\FileStorageInterface. Add a
    | driver: implement the interface, register it here, set FILES_DRIVER.
    |
    */

    'driver' => env('FILES_DRIVER', 'laravel_disk'),

    'drivers' => [
        'laravel_disk' => LaravelDiskStorage::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Disk (laravel_disk driver)
    |--------------------------------------------------------------------------
    |
    | A disk from config/filesystems.php. "local" is storage/app/private, which
    | the web server never serves directly.
    |
    */

    'disk' => env('FILES_DISK', 'local'),

];
