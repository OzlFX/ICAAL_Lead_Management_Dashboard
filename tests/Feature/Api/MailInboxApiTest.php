<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Contracts\Mail\MailerInterface;
use App\Mail\MailAddress;
use App\Mail\MailMessage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class MailInboxApiTest extends DoctrineTestCase
{
    #[Test]
    public function caughtEmailsCanBeListedAndFetched(): void
    {
        $this->sendEmail('Hello');

        $id = $this->getJson('/api/mail/inbox')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.subject', 'Hello')
            ->assertJsonPath('data.0.to.0.email', 'to@example.com')
            ->json('data.0.id');

        $this->getJson("/api/mail/inbox/{$id}")
            ->assertOk()
            ->assertJsonPath('data.textBody', 'Body')
            ->assertJsonPath('data.from.email', config('mailer.from.address'));
    }

    #[Test]
    public function theDashboardCardGetsJustTheNewest(): void
    {
        $this->sendEmail('One');
        $this->sendEmail('Two');
        $this->sendEmail('Three');

        $this->getJson('/api/mail/inbox?limit=2')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/mail/inbox')->assertOk()->assertJsonCount(3, 'data');
    }

    #[Test]
    public function theInboxCanBeCleared(): void
    {
        $this->sendEmail('One');
        $this->sendEmail('Two');

        $this->deleteJson('/api/mail/inbox')->assertNoContent();

        $this->getJson('/api/mail/inbox')->assertOk()->assertJsonCount(0, 'data');
    }

    #[Test]
    public function aMissingEmailReturns404(): void
    {
        $this->getJson('/api/mail/inbox/999')->assertNotFound();
    }

    #[Test]
    public function theInboxIsUnavailableWhenDisabled(): void
    {
        config(['mailer.inbox_enabled' => false]);
        $this->sendEmail('Secret reset link');

        $this->getJson('/api/mail/inbox')->assertNotFound();
        $this->deleteJson('/api/mail/inbox')->assertNotFound();
    }

    #[Test]
    public function theInboxDefaultsToOffInProduction(): void
    {
        $config = require base_path('config/mailer.php');

        self::assertTrue($config['inbox_enabled'], 'Enabled in the testing environment.');

        putenv('APP_ENV=production');
        $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'production';

        try {
            $production = require base_path('config/mailer.php');
        } finally {
            putenv('APP_ENV=testing');
            $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'testing';
        }

        self::assertFalse($production['inbox_enabled']);
    }

    private function sendEmail(string $subject): void
    {
        $this->app->make(MailerInterface::class)
            ->send(new MailMessage([new MailAddress('to@example.com')], $subject, 'Body'));
    }
}
