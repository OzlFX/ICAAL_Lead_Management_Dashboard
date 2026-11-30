<?php

declare(strict_types=1);

namespace Tests\Unit\Mail;

use App\Contracts\Mail\MailerInterface;
use App\Contracts\Mail\MailTransportInterface;
use App\Contracts\Mappers\CaughtEmailsMapperInterface;
use App\Mail\Drivers\LocalMailCatcher;
use App\Mail\MailAddress;
use App\Mail\MailMessage;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DoctrineTestCase;

final class LocalMailCatcherTest extends DoctrineTestCase
{
    #[Test]
    public function itIsTheConfiguredTransport(): void
    {
        self::assertInstanceOf(LocalMailCatcher::class, $this->app->make(MailTransportInterface::class));
    }

    #[Test]
    public function sendingThroughTheWrapperStoresTheEmail(): void
    {
        $this->app->make(MailerInterface::class)->send(new MailMessage(
            to: [new MailAddress('jane@example.com', 'Jane'), new MailAddress('joe@example.com')],
            subject: 'Quarterly report',
            textBody: 'Plain body',
            htmlBody: '<p>HTML body</p>',
        ));

        $this->clearIdentityMap();
        $caught = $this->app->make(CaughtEmailsMapperInterface::class)->findAll();

        self::assertCount(1, $caught);
        self::assertSame('Quarterly report', $caught[0]->getSubject());
        self::assertSame(config('mailer.from.address'), $caught[0]->getFromAddress());
        self::assertSame(
            [['email' => 'jane@example.com', 'name' => 'Jane'], ['email' => 'joe@example.com', 'name' => null]],
            $caught[0]->getRecipients(),
        );
        self::assertSame('Plain body', $caught[0]->getTextBody());
        self::assertSame('<p>HTML body</p>', $caught[0]->getHtmlBody());
        self::assertNotNull($caught[0]->getCreatedAt());
    }

    #[Test]
    public function theTransportRefusesAMessageWithoutASender(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->app->make(LocalMailCatcher::class)
            ->deliver(new MailMessage([new MailAddress('a@example.com')], 'Hi', 'Body'));
    }
}
