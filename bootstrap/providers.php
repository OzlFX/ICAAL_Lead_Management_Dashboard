<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Providers\AuthServiceProvider;
use App\Providers\DoctrineConsoleServiceProvider;
use App\Providers\DoctrineServiceProvider;
use App\Providers\FileStorageServiceProvider;
use App\Providers\MailServiceProvider;
use App\Providers\MapperServiceProvider;

return [
    AppServiceProvider::class,
    DoctrineServiceProvider::class,
    DoctrineConsoleServiceProvider::class,
    MapperServiceProvider::class,
    MailServiceProvider::class,
    FileStorageServiceProvider::class,
    AuthServiceProvider::class,
];
