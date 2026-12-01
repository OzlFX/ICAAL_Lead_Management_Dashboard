<?php

declare(strict_types=1);

namespace App\Files;

/**
 * A file read back from storage, ready to send to the browser.
 */
final readonly class StoredFile
{
    public function __construct(
        public string $contents,
        public string $mimeType,
    ) {
    }
}
