<?php

declare(strict_types=1);

namespace App\Mail\Drivers;

use App\Contracts\Mail\MailTransportInterface;
use App\Contracts\Mappers\CaughtEmailsMapperInterface;
use App\Entities\CaughtEmail;
use App\Mail\MailAddress;
use App\Mail\MailMessage;
use InvalidArgumentException;

/**
 * Development transport: nothing leaves the machine. Every message is stored
 * in the local database and can be read on the /inbox page.
 */
final readonly class LocalMailCatcher implements MailTransportInterface
{
    public function __construct(private CaughtEmailsMapperInterface $caughtEmails)
    {
    }

    public function deliver(MailMessage $message): void
    {
        $from = $message->from
            ?? throw new InvalidArgumentException('Transports require a message with a "from" address.');

        $this->caughtEmails->insert(new CaughtEmail(
            fromAddress: $from->email,
            fromName: $from->name,
            recipients: array_map(
                static fn (MailAddress $recipient): array => $recipient->toArray(),
                $message->to,
            ),
            subject: $message->subject,
            textBody: $message->textBody,
            htmlBody: $message->htmlBody,
            replyToAddress: $message->replyTo?->email,
            replyToName: $message->replyTo?->name,
        ));
    }
}
