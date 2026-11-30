<?php

declare(strict_types=1);

namespace App\Mail\Messages;

use App\Entities\User;
use App\Mail\MailAddress;
use App\Mail\MailMessage;

/**
 * Builds the "reset your password" email.
 */
final class PasswordResetEmail
{
    public static function for(User $user, string $resetUrl, int $expiryMinutes): MailMessage
    {
        $name = $user->getName();

        return new MailMessage(
            to: [new MailAddress($user->getEmail(), $name)],
            subject: 'Reset your ICAAL password',
            textBody: "Hi {$name},\n\n"
                . "We received a request to reset your password. Open this link to choose a new one:\n\n"
                . "{$resetUrl}\n\n"
                . "The link expires in {$expiryMinutes} minutes and can be used once.\n"
                . "If you didn't ask for this, you can ignore this email; your password won't change.\n\n"
                . 'The ICAAL team',
            htmlBody: '<p>Hi ' . e($name) . ',</p>'
                . '<p>We received a request to reset your password. Click the button below to choose a new one.</p>'
                . '<p><a href="' . e($resetUrl) . '" style="display:inline-block;padding:10px 18px;'
                . 'background:rgb(2,111,176);color:#ffffff;text-decoration:none;border-radius:6px;">'
                . 'Reset password</a></p>'
                . '<p>Or paste this link into your browser:<br>'
                . '<span style="word-break:break-all;">' . e($resetUrl) . '</span></p>'
                . '<p>The link expires in ' . $expiryMinutes . ' minutes and can be used once. '
                . "If you didn't ask for this, you can ignore this email; your password won't change.</p>"
                . '<p>The ICAAL team</p>',
        );
    }
}
