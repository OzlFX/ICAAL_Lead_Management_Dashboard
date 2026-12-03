<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasCreatedAt;
use App\Entities\Concerns\HasIntegerId;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "caught_emails" table: every message "sent" through the local
 * mail catcher. Read and write it only through CaughtEmailsMapper.
 */
#[ORM\Entity]
#[ORM\Table(name: 'caught_emails')]
#[ORM\HasLifecycleCallbacks]
class CaughtEmail
{
    use HasIntegerId;
    use HasCreatedAt;

    /**
     * @param list<array{email: string, name: string|null}> $recipients
     */
    public function __construct(
        #[ORM\Column(name: 'from_address', type: Types::STRING, length: 255)]
        private string $fromAddress,
        #[ORM\Column(name: 'from_name', type: Types::STRING, length: 255, nullable: true)]
        private ?string $fromName,
        #[ORM\Column(type: Types::JSON)]
        private array $recipients,
        #[ORM\Column(type: Types::STRING, length: 998)]
        private string $subject,
        #[ORM\Column(name: 'text_body', type: Types::TEXT)]
        private string $textBody,
        #[ORM\Column(name: 'html_body', type: Types::TEXT, nullable: true)]
        private ?string $htmlBody = null,
        #[ORM\Column(name: 'reply_to_address', type: Types::STRING, length: 255, nullable: true)]
        private ?string $replyToAddress = null,
        #[ORM\Column(name: 'reply_to_name', type: Types::STRING, length: 255, nullable: true)]
        private ?string $replyToName = null,
    ) {
    }

    public function getReplyToAddress(): ?string
    {
        return $this->replyToAddress;
    }

    public function getReplyToName(): ?string
    {
        return $this->replyToName;
    }

    public function getFromAddress(): string
    {
        return $this->fromAddress;
    }

    public function getFromName(): ?string
    {
        return $this->fromName;
    }

    /**
     * @return list<array{email: string, name: string|null}>
     */
    public function getRecipients(): array
    {
        return $this->recipients;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getTextBody(): string
    {
        return $this->textBody;
    }

    public function getHtmlBody(): ?string
    {
        return $this->htmlBody;
    }
}
