<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Mappers\CaughtEmailsMapperInterface;
use App\Contracts\Mappers\PasswordResetTokensMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Mappers\CaughtEmailsMapper;
use App\Mappers\PasswordResetTokensMapper;
use App\Mappers\UsersMapper;
use Illuminate\Support\ServiceProvider;

/**
 * Binds every mapper interface to its Doctrine implementation.
 *
 * Adding a new entity? Add its interface => mapper pair here.
 */
final class MapperServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $singletons = [
        UsersMapperInterface::class => UsersMapper::class,
        CaughtEmailsMapperInterface::class => CaughtEmailsMapper::class,
        PasswordResetTokensMapperInterface::class => PasswordResetTokensMapper::class,
    ];
}
