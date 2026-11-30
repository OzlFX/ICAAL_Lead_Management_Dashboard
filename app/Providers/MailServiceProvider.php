<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Mail\MailerInterface;
use App\Contracts\Mail\MailTransportInterface;
use App\Mail\MailAddress;
use App\Mail\Mailer;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

/**
 * Wires the mail wrapper from config/mailer.php.
 *
 * Swapping mail libraries never touches this class: register the new driver
 * in config/mailer.php and change MAILER_DRIVER.
 */
final class MailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            MailTransportInterface::class,
            fn (Application $app): MailTransportInterface => $app->make(
                $this->resolveDriverClass($app->make('config')),
            ),
        );

        $this->app->singleton(
            MailerInterface::class,
            static fn (Application $app): MailerInterface => new Mailer(
                $app->make(MailTransportInterface::class),
                new MailAddress(
                    $app->make('config')->get('mailer.from.address'),
                    $app->make('config')->get('mailer.from.name'),
                ),
            ),
        );
    }

    /**
     * @return class-string<MailTransportInterface>
     */
    private function resolveDriverClass(Config $config): string
    {
        $driver = (string) $config->get('mailer.driver');
        $class = $config->get("mailer.drivers.{$driver}");

        if (! is_string($class) || ! is_subclass_of($class, MailTransportInterface::class)) {
            throw new InvalidArgumentException(sprintf(
                'Mail driver "%s" is not registered in config/mailer.php or does not implement %s.',
                $driver,
                MailTransportInterface::class,
            ));
        }

        return $class;
    }
}
