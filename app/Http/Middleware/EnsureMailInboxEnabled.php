<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The local mail inbox shows password reset links, so it must never be
 * reachable in production. See config/mailer.php → inbox_enabled.
 */
final readonly class EnsureMailInboxEnabled
{
    public function __construct(private Config $config)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) $this->config->get('mailer.inbox_enabled'), Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
