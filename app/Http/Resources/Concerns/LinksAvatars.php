<?php

declare(strict_types=1);

namespace App\Http\Resources\Concerns;

/**
 * The URL a profile picture is served from, or null without one. The ?v=
 * part changes with the stored file, so a new picture isn't hidden by the
 * browser's cache.
 */
trait LinksAvatars
{
    protected function avatarUrl(string $endpoint, ?string $storedPath): ?string
    {
        return $storedPath === null ? null : $endpoint . '?v=' . substr(hash('sha256', $storedPath), 0, 12);
    }
}
