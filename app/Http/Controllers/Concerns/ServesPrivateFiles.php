<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Files\StoredFile;
use Illuminate\Http\Response;

/**
 * Sends a privately stored file (e.g. a profile picture) to the one caller
 * the service already allowed: never publicly cached, never sniffed as
 * another type. 404 when there's no file.
 */
trait ServesPrivateFiles
{
    protected function privateFile(?StoredFile $file): Response
    {
        if ($file === null) {
            abort(Response::HTTP_NOT_FOUND);
        }

        return new Response($file->contents, Response::HTTP_OK, [
            'Content-Type' => $file->mimeType,
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
