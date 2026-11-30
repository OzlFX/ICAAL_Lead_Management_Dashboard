<?php

declare(strict_types=1);

namespace App\Contracts\Mail;

use App\Mail\MailMessage;

/**
 * The ONLY mail API application code may use.
 *
 * Never call a mail library (Laravel Mail, Symfony Mailer, a provider SDK)
 * directly. Depend on this interface; the configured transport does the rest.
 */
interface MailerInterface
{
    public function send(MailMessage $message): void;
}
