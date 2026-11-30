<?php

declare(strict_types=1);

namespace App\Contracts\Mail;

use App\Mail\MailMessage;

/**
 * Implemented by each mail driver in app/Mail/Drivers.
 *
 * A transport only delivers. Behaviour shared by all drivers (such as the
 * default sender) is applied before this is called, by App\Mail\Mailer.
 * Messages passed to deliver() always have a "from" address.
 */
interface MailTransportInterface
{
    public function deliver(MailMessage $message): void;
}
