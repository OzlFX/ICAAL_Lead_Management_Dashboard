<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasCreatedAt;
use App\Entities\Concerns\HasIntegerId;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "lead_emails" table: a record of each email sent to a lead's
 * customer from the Leads page, kept by the app whichever mail driver
 * delivers it. Rows are only ever added. Read and write it only through
 * LeadEmailsMapper.
 *
 * - business_id: the installer business that sent it (NULL when sent from
 *   the Management portal). Each business sees only its own;
 * - sent_by: who wrote it (NULL once that user is deleted);
 * - from/to addresses and names, subject and the message written, as at
 *   the time it was sent.
 */
#[ORM\Entity]
#[ORM\Table(name: 'lead_emails')]
#[ORM\HasLifecycleCallbacks]
class LeadEmail
{
    use HasIntegerId;
    use HasCreatedAt;

    #[ORM\ManyToOne(targetEntity: Enquiry::class)]
    #[ORM\JoinColumn(name: 'enquiry_id', nullable: false, onDelete: 'CASCADE')]
    private Enquiry $enquiry;

    #[ORM\ManyToOne(targetEntity: Business::class)]
    #[ORM\JoinColumn(name: 'business_id', nullable: true, onDelete: 'RESTRICT')]
    private ?Business $business;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'sent_by', nullable: true, onDelete: 'SET NULL')]
    private ?User $sentBy;

    #[ORM\Column(name: 'from_address', type: Types::STRING, length: 255)]
    private string $fromAddress;

    #[ORM\Column(name: 'from_name', type: Types::STRING, length: 255, nullable: true)]
    private ?string $fromName;

    #[ORM\Column(name: 'to_address', type: Types::STRING, length: 255)]
    private string $toAddress;

    #[ORM\Column(name: 'to_name', type: Types::STRING, length: 255, nullable: true)]
    private ?string $toName;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $subject;

    #[ORM\Column(type: Types::TEXT)]
    private string $message;

    public function __construct(
        Enquiry $enquiry,
        ?Business $business,
        User $sentBy,
        string $fromAddress,
        ?string $fromName,
        string $toAddress,
        ?string $toName,
        string $subject,
        string $message,
    ) {
        $this->enquiry = $enquiry;
        $this->business = $business;
        $this->sentBy = $sentBy;
        $this->fromAddress = $fromAddress;
        $this->fromName = $fromName;
        $this->toAddress = $toAddress;
        $this->toName = $toName;
        $this->subject = $subject;
        $this->message = trim($message);
    }

    public function getEnquiry(): Enquiry
    {
        return $this->enquiry;
    }

    public function getBusiness(): ?Business
    {
        return $this->business;
    }

    public function getSentBy(): ?User
    {
        return $this->sentBy;
    }

    public function getFromAddress(): string
    {
        return $this->fromAddress;
    }

    public function getFromName(): ?string
    {
        return $this->fromName;
    }

    public function getToAddress(): string
    {
        return $this->toAddress;
    }

    public function getToName(): ?string
    {
        return $this->toName;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getMessage(): string
    {
        return $this->message;
    }
}
