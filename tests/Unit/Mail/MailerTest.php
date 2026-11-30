<?php

declare(strict_types=1);

namespace Tests\Unit\Mail;

use App\Contracts\Mail\MailTransportInterface;
use App\Mail\MailAddress;
use App\Mail\Mailer;
use App\Mail\MailMessage;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MailerTest extends TestCase
{
    private MailAddress $defaultFrom;

    /** @var list<MailMessage> */
    private array $delivered = [];

    private Mailer $mailer;

    protected function setUp(): void
    {
        $this->defaultFrom = new MailAddress('default@example.com', 'Default');

        $transport = new class ($this->delivered) implements MailTransportInterface {
            /** @param list<MailMessage> $delivered */
            public function __construct(private array &$delivered)
            {
            }

            public function deliver(MailMessage $message): void
            {
                $this->delivered[] = $message;
            }
        };

        $this->mailer = new Mailer($transport, $this->defaultFrom);
    }

    #[Test]
    public function itAppliesTheDefaultSenderWhenNoneIsSet(): void
    {
        $this->mailer->send(new MailMessage([new MailAddress('to@example.com')], 'Hi', 'Body'));

        self::assertCount(1, $this->delivered);
        self::assertSame($this->defaultFrom, $this->delivered[0]->from);
    }

    #[Test]
    public function itKeepsAnExplicitSender(): void
    {
        $explicit = new MailAddress('explicit@example.com');

        $this->mailer->send(new MailMessage([new MailAddress('to@example.com')], 'Hi', 'Body', from: $explicit));

        self::assertSame($explicit, $this->delivered[0]->from);
    }
}
