<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Mappers\BusinessesMapperInterface;
use App\Contracts\Mappers\CaughtEmailsMapperInterface;
use App\Contracts\Mappers\EnquiriesMapperInterface;
use App\Contracts\Mappers\HomeImprovementsMapperInterface;
use App\Contracts\Mappers\ManagementPermissionsMapperInterface;
use App\Contracts\Mappers\PasswordResetTokensMapperInterface;
use App\Contracts\Mappers\PortalsMapperInterface;
use App\Contracts\Mappers\ProfilesMapperInterface;
use App\Contracts\Mappers\RolesMapperInterface;
use App\Contracts\Mappers\UserPermissionsMapperInterface;
use App\Contracts\Mappers\UsersMapperInterface;
use App\Mappers\BusinessesMapper;
use App\Mappers\CaughtEmailsMapper;
use App\Mappers\EnquiriesMapper;
use App\Mappers\HomeImprovementsMapper;
use App\Mappers\ManagementPermissionsMapper;
use App\Mappers\PasswordResetTokensMapper;
use App\Mappers\PortalsMapper;
use App\Mappers\ProfilesMapper;
use App\Mappers\RolesMapper;
use App\Mappers\UserPermissionsMapper;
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
        UserPermissionsMapperInterface::class => UserPermissionsMapper::class,
        PortalsMapperInterface::class => PortalsMapper::class,
        RolesMapperInterface::class => RolesMapper::class,
        ManagementPermissionsMapperInterface::class => ManagementPermissionsMapper::class,
        BusinessesMapperInterface::class => BusinessesMapper::class,
        HomeImprovementsMapperInterface::class => HomeImprovementsMapper::class,
        EnquiriesMapperInterface::class => EnquiriesMapper::class,
        ProfilesMapperInterface::class => ProfilesMapper::class,
        CaughtEmailsMapperInterface::class => CaughtEmailsMapper::class,
        PasswordResetTokensMapperInterface::class => PasswordResetTokensMapper::class,
    ];
}
