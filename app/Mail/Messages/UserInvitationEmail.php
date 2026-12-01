<?php

declare(strict_types=1);

namespace App\Mail\Messages;

use App\Auth\UserAccount;
use App\Mail\MailAddress;
use App\Mail\MailMessage;
use App\Mail\Messages\Concerns\DescribesPortalAccess;

/**
 * Sent when a Super Admin adds a user. The user has no password yet, so the
 * email carries a single-use link to choose one.
 */
final class UserInvitationEmail
{
    use DescribesPortalAccess;

    public static function for(UserAccount $account, string $setPasswordUrl, int $expiryMinutes): MailMessage
    {
        $access = self::describeAccess($account->permissions);

        return new MailMessage(
            to: [new MailAddress($account->user->getEmail())],
            subject: "You've been invited to the ICAAL Lead Management Dashboard",
            textBody: "Hello,\n\nAn account has been created for you, with {$access}.\n\n"
                . "Choose your password to sign in:\n\n{$setPasswordUrl}\n\n"
                . "The link expires in {$expiryMinutes} minutes and can be used once. After that, use "
                . "\"Forgot password?\" on the sign-in page to get a new one.\n\nThe ICAAL team",
            htmlBody: '<p>Hello,</p>'
                . '<p>An account has been created for you, with ' . e($access) . '.</p>'
                . '<p><a href="' . e($setPasswordUrl) . '" style="display:inline-block;padding:10px 18px;'
                . 'background:rgb(2,111,176);color:#ffffff;text-decoration:none;border-radius:6px;">'
                . 'Choose your password</a></p>'
                . '<p>The link expires in ' . $expiryMinutes . ' minutes and can be used once. After that, use '
                . '"Forgot password?" on the sign-in page to get a new one.</p>'
                . '<p>The ICAAL team</p>',
        );
    }
}
