<?php

declare(strict_types=1);

namespace App\Providers;

use App\Auth\DoctrineUserProvider;
use App\Services\PasswordResetService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Wires Laravel's session authentication to Doctrine (via the "doctrine"
 * user provider used in config/auth.php) and defines auth rate limits.
 */
final class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            StatefulGuard::class,
            static fn (Application $app): StatefulGuard => $app->make('auth')->guard('web'),
        );

        $this->app->when(PasswordResetService::class)
            ->needs('$expiryMinutes')
            ->giveConfig('auth.passwords.users.expire', 60);
    }

    public function boot(): void
    {
        $this->app->make('auth')->provider(
            'doctrine',
            static fn (Application $app): DoctrineUserProvider => $app->make(DoctrineUserProvider::class),
        );

        RateLimiter::for('login', static fn (Request $request): Limit => Limit::perMinute(5)
            ->by(self::throttleKey($request)));

        RateLimiter::for('password-reset', static fn (Request $request): Limit => Limit::perMinute(3)
            ->by(self::throttleKey($request)));
    }

    /**
     * Per email + IP, so one attacker can't lock out every account and one
     * account can't be hammered from one address.
     */
    private static function throttleKey(Request $request): string
    {
        return mb_strtolower(trim((string) $request->input('email'))) . '|' . $request->ip();
    }
}
