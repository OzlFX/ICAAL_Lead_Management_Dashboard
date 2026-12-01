<?php

declare(strict_types=1);

namespace App\Contracts\Files;

/**
 * Where the app keeps uploaded files (e.g. profile pictures). App code uses
 * only this interface; the driver behind it is chosen in config/files.php,
 * so moving to S3 or similar is a new driver, not a code change.
 *
 * Paths are relative ("avatars/abc.png"). Files are private: nothing here
 * hands out public URLs; the app serves a file only to whoever may see it.
 */
interface FileStorageInterface
{
    public function put(string $path, string $contents): void;

    /**
     * The file's contents, or null if there is no such file.
     */
    public function get(string $path): ?string;

    public function delete(string $path): void;
}
