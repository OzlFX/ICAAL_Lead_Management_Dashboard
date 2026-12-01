<?php

declare(strict_types=1);

namespace App\Mail\Messages;

use App\Auth\UserAccount;
use App\Mail\MailAddress;
use App\Mail\MailMessage;
use App\Mail\Messages\Concerns\DescribesPortalAccess;

/**
 * Sent when an account is created with a password already set
 * (`php artisan users:create`).
 *
 * One class per email keeps content out of services and controllers.
 */
final class WelcomeEmail
{
    use DescribesPortalAccess;

    public static function for(UserAccount $account, string $loginUrl): MailMessage
    {
        $access = self::describeAccess($account->permissions);

        return new MailMessage(
            to: [new MailAddress($account->user->getEmail())],
            subject: 'Welcome to the ICAAL Lead Management Dashboard',
            textBody: "Hello,\n\nYour account has been created. You have {$access}. "
                . "Sign in at:\n\n{$loginUrl}\n\nThe ICAAL team",
            htmlBody: '<p>Hello,</p>'
                . '<p>Your account has been created. You have ' . e($access) . '.</p>'
                . '<p><a href="' . e($loginUrl) . '">Sign in</a></p>'
                . '<p>The ICAAL team</p>',
        );
    }
}
