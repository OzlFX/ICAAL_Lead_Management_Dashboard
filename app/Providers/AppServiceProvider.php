<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The public enquiry form: 5 submissions a minute per IP address, so
        // it can't be used to flood the leads list.
        RateLimiter::for('enquiries', static fn (Request $request): Limit => Limit::perMinute(5)
            ->by((string) $request->ip()));

        // Emails to leads' clients: 20 a minute per signed-in user.
        RateLimiter::for('lead-emails', static fn (Request $request): Limit => Limit::perMinute(20)
            ->by('user:' . ($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }
}
