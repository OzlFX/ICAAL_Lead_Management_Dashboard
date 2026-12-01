<?php

declare(strict_types=1);

namespace App\Files\Drivers;

use App\Contracts\Files\FileStorageInterface;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Contracts\Filesystem\Filesystem;

/**
 * Stores files on a Laravel filesystem disk (config/filesystems.php). The
 * default "local" disk is storage/app/private: not reachable from the web.
 */
final readonly class LaravelDiskStorage implements FileStorageInterface
{
    public function __construct(
        private FilesystemFactory $filesystems,
        private string $disk,
    ) {
    }

    public function put(string $path, string $contents): void
    {
        $this->disk()->put($path, $contents);
    }

    public function get(string $path): ?string
    {
        return $this->disk()->exists($path) ? $this->disk()->get($path) : null;
    }

    public function delete(string $path): void
    {
        $this->disk()->delete($path);
    }

    /**
     * Resolved on each call, so a faked disk in tests is picked up.
     */
    private function disk(): Filesystem
    {
        return $this->filesystems->disk($this->disk);
    }
}
