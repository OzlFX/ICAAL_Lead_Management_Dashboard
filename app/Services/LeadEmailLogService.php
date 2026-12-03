<?php

declare(strict_types=1);

namespace App\Services;

use App\Auth\LeadEmailEntry;
use App\Auth\LeadScope;
use App\Contracts\Mappers\LeadEmailsMapperInterface;
use App\Entities\Business;
use App\Entities\Enquiry;
use App\Entities\LeadEmail;
use App\Mail\MailMessage;
use LogicException;

/**
 * The app's own record of emails sent to leads' customers (whatever mail
 * driver delivers them): EnquiryService records each one after sending it,
 * and an installer business sees the ones it sent (the dashboard's Sent
 * Emails card). Each business only ever sees its own.
 */
final readonly class LeadEmailLogService
{
    public const string REMOVED_USER = 'A removed user';

    public function __construct(
        private LeadEmailsMapperInterface $emails,
        private ProfileService $profiles,
    ) {
    }

    /**
     * Records $message, sent about $enquiry by $scope's user: for their
     * business, or for Management (no business). $written is the text they
     * wrote, without the email's greeting and signature.
     */
    public function record(LeadScope $scope, Enquiry $enquiry, MailMessage $message, string $written): void
    {
        $from = $message->from ?? throw new LogicException('A lead email needs a sender.');
        $to = $message->to[0];

        $this->emails->insert(new LeadEmail(
            $enquiry,
            $scope->business,
            $scope->user,
            $from->email,
            $from->name,
            $to->email,
            $to->name,
            $message->subject,
            $written,
        ));
    }

    /**
     * The emails $business sent, newest first (at most $limit when given).
     *
     * @return list<LeadEmailEntry>
     */
    public function sentBy(Business $business, ?int $limit = null): array
    {
        /** @var array<string, string> $names Display name per user id, looked up once each. */
        $names = [];

        return array_map(
            function (LeadEmail $email) use (&$names): LeadEmailEntry {
                $user = $email->getSentBy();

                return new LeadEmailEntry(
                    $email,
                    $user === null
                        ? self::REMOVED_USER
                        : ($names[(string) $user->getId()] ??= $this->profiles->displayName($user)),
                );
            },
            $this->emails->findSentBy($business, $limit),
        );
    }
}
