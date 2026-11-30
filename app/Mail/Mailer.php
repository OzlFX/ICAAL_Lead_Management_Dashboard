<?php

declare(strict_types=1);

namespace App\Mail;

use App\Contracts\Mail\MailerInterface;
use App\Contracts\Mail\MailTransportInterface;

/**
 * The wrapper: applies behaviour common to every driver, then hands the
 * message to whichever transport is configured.
 */
final readonly class Mailer implements MailerInterface
{
    public function __construct(
        private MailTransportInterface $transport,
        private MailAddress $defaultFrom,
    ) {
    }

    public function send(MailMessage $message): void
    {
        $this->transport->deliver(
            $message->from === null ? $message->withFrom($this->defaultFrom) : $message,
        );
    }
}
