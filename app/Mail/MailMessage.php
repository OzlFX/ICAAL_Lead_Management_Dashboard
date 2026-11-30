<?php

declare(strict_types=1);

namespace App\Mail;

use InvalidArgumentException;

/**
 * Library-agnostic description of an email.
 *
 * Immutable: use the with*() methods to derive a changed copy.
 */
final readonly class MailMessage
{
    /**
     * @param list<MailAddress> $to
     */
    public function __construct(
        public array $to,
        public string $subject,
        public string $textBody,
        public ?string $htmlBody = null,
        public ?MailAddress $from = null,
    ) {
        if ($to === []) {
            throw new InvalidArgumentException('A mail message needs at least one recipient.');
        }

        foreach ($to as $recipient) {
            if (! $recipient instanceof MailAddress) {
                throw new InvalidArgumentException('Every recipient must be a ' . MailAddress::class . '.');
            }
        }

        if (trim($subject) === '') {
            throw new InvalidArgumentException('A mail message needs a subject.');
        }
    }

    public function withFrom(MailAddress $from): self
    {
        return new self($this->to, $this->subject, $this->textBody, $this->htmlBody, $from);
    }
}
