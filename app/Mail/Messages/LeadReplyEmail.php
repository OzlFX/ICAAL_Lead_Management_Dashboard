<?php

declare(strict_types=1);

namespace App\Mail\Messages;

use App\Entities\Enquiry;
use App\Mail\MailAddress;
use App\Mail\MailMessage;

/**
 * A message from a business (or Management) to the person who sent an
 * enquiry, written on the Leads page.
 *
 * It is sent from the site's own address (the mailer's default "from"), so
 * it can be delivered, with Reply-To set to the business, so the client's
 * reply goes straight to them.
 */
final class LeadReplyEmail
{
    public static function for(Enquiry $enquiry, string $body, MailAddress $replyTo): MailMessage
    {
        $improvement = $enquiry->getHomeImprovement()->getName();
        $sender = $replyTo->name ?? $replyTo->email;
        $body = trim($body);

        return new MailMessage(
            to: [new MailAddress($enquiry->getEmail(), $enquiry->getName())],
            subject: "Your {$improvement} enquiry",
            textBody: "Hello {$enquiry->getName()},\n\n{$body}\n\n{$sender}\n\n"
                . "You can reply to this email to contact {$sender} directly.",
            htmlBody: '<p>Hello ' . e($enquiry->getName()) . ',</p>'
                . '<p>' . nl2br(e($body)) . '</p>'
                . '<p>' . e($sender) . '</p>'
                . '<p style="color:#666;font-size:12px;">You can reply to this email to contact '
                . e($sender) . ' directly.</p>',
            replyTo: $replyTo,
        );
    }
}
