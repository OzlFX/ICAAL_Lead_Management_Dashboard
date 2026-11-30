<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class SpaRoutesTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function spaPaths(): array
    {
        return [
            'root' => ['/'],
            'users' => ['/users'],
            'inbox' => ['/inbox'],
            'unknown page' => ['/does/not/exist'],
        ];
    }

    #[Test]
    #[DataProvider('spaPaths')]
    public function nonApiPathsServeTheVueShell(string $path): void
    {
        $this->withoutVite();

        $this->get($path)->assertOk()->assertSee('<div id="app"></div>', false);
    }

    #[Test]
    public function unknownApiPathsAreNotSwallowedByTheSpa(): void
    {
        $this->getJson('/api/nope')->assertNotFound();
    }

    #[Test]
    public function theHealthCheckStillWorks(): void
    {
        $this->get('/up')->assertOk();
    }
}
