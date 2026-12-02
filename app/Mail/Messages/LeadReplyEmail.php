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
 * It is sent from the business's sender email (Business Settings), or for
 * Management from the user's own address, so the client sees who wrote and
 * their reply goes straight back to that address.
 *
 * A real mail provider will only deliver mail "from" a domain it's allowed
 * to send for (SPF/DKIM), so each business's sender domain will need to be
 * verified with whichever provider is set up.
 */
final class LeadReplyEmail
{
    public static function for(Enquiry $enquiry, string $body, MailAddress $from): MailMessage
    {
        $improvement = $enquiry->getHomeImprovement()->getName();
        $customer = $enquiry->getCustomer();
        $sender = $from->name ?? $from->email;
        $body = trim($body);

        return new MailMessage(
            to: [new MailAddress($customer->getEmail(), $customer->getName())],
            subject: "Your {$improvement} enquiry",
            textBody: "Hello {$customer->getName()},\n\n{$body}\n\n{$sender}\n\n"
                . "You can reply to this email to contact {$sender} directly.",
            htmlBody: '<p>Hello ' . e($customer->getName()) . ',</p>'
                . '<p>' . nl2br(e($body)) . '</p>'
                . '<p>' . e($sender) . '</p>'
                . '<p style="color:#666;font-size:12px;">You can reply to this email to contact '
                . e($sender) . ' directly.</p>',
            from: $from,
        );
    }
}
