<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class SpaRoutesTest extends TestCase
{
    /**
     * Vue Router handles these in the browser (including auth redirects), so
     * the server just serves the app shell.
     *
     * @return array<string, array{string}>
     */
    public static function spaPaths(): array
    {
        return [
            'root' => ['/'],
            'login' => ['/login'],
            'forgot password' => ['/forgot-password'],
            'reset password' => ['/reset-password?token=abc&email=a@example.com'],
            'management home' => ['/management/home'],
            'installer leads' => ['/installer/leads'],
            'inbox' => ['/inbox'],
            'public enquiry form' => ['/enquiry'],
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
    public function theShellTellsTheAppWhetherTheMailInboxIsAvailable(): void
    {
        $this->withoutVite();

        $this->get('/login')->assertSee('<meta name="mail-inbox-enabled" content="true">', false);

        config(['mailer.inbox_enabled' => false]);

        $this->get('/login')->assertSee('<meta name="mail-inbox-enabled" content="false">', false);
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
