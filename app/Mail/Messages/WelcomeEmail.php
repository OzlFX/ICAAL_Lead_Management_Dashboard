<?php

declare(strict_types=1);

namespace App\Mail\Messages;

use App\Entities\User;
use App\Mail\MailAddress;
use App\Mail\MailMessage;

/**
 * Builds the email sent when a user is created.
 *
 * One class per email keeps content out of services and controllers.
 */
final class WelcomeEmail
{
    public static function for(User $user): MailMessage
    {
        $name = $user->getName();

        return new MailMessage(
            to: [new MailAddress($user->getEmail(), $name)],
            subject: 'Welcome to the ICAAL Lead Management Dashboard',
            textBody: "Hi {$name},\n\nYour account has been created.\n\nThe ICAAL team",
            htmlBody: '<p>Hi ' . e($name) . ',</p><p>Your account has been created.</p><p>The ICAAL team</p>',
        );
    }
}
