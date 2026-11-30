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

    private function sendEmail(string $subject): void
    {
        $this->app->make(MailerInterface::class)
            ->send(new MailMessage([new MailAddress('to@example.com')], $subject, 'Body'));
    }
}
