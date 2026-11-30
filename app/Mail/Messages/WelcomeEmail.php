<?php

declare(strict_types=1);

namespace App\Mail\Messages;

use App\Entities\User;
use App\Mail\MailAddress;
use App\Mail\MailMessage;

/**
 * Builds the email sent when a user account is created.
 *
 * One class per email keeps content out of services and controllers.
 */
final class WelcomeEmail
{
    public static function for(User $user, string $loginUrl): MailMessage
    {
        $name = $user->getName();
        $portal = $user->getType()->label();

        return new MailMessage(
            to: [new MailAddress($user->getEmail(), $name)],
            subject: 'Welcome to the ICAAL Lead Management Dashboard',
            textBody: "Hi {$name},\n\nYour {$portal} account has been created. Sign in at:\n\n{$loginUrl}\n\n"
                . 'The ICAAL team',
            htmlBody: '<p>Hi ' . e($name) . ',</p>'
                . '<p>Your ' . e($portal) . ' account has been created.</p>'
                . '<p><a href="' . e($loginUrl) . '">Sign in</a></p>'
                . '<p>The ICAAL team</p>',
        );
    }
}
