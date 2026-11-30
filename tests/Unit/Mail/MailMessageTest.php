<?php

declare(strict_types=1);

namespace Tests\Unit\Mail;

use App\Mail\MailAddress;
use App\Mail\MailMessage;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MailMessageTest extends TestCase
{
    #[Test]
    public function itRejectsAMessageWithoutRecipients(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MailMessage(to: [], subject: 'Hi', textBody: 'Body');
    }

    #[Test]
    public function itRejectsABlankSubject(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MailMessage(to: [new MailAddress('a@example.com')], subject: '  ', textBody: 'Body');
    }

    #[Test]
    public function itRejectsAnInvalidEmailAddress(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MailAddress('not-an-email');
    }

    #[Test]
    public function withFromReturnsACopyAndLeavesTheOriginalUnchanged(): void
    {
        $original = new MailMessage([new MailAddress('a@example.com')], 'Hi', 'Body');
        $from = new MailAddress('sender@example.com', 'Sender');

        $copy = $original->withFrom($from);

        self::assertNull($original->from);
        self::assertSame($from, $copy->from);
        self::assertSame($original->to, $copy->to);
    }
}
