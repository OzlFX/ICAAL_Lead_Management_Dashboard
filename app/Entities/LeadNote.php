<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasCreatedAt;
use App\Entities\Concerns\HasIntegerId;
use App\Entities\Concerns\HasUpdatedAt;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

/**
 * Maps the "lead_notes" table: a note an installer business wrote on a lead
 * allocated to it. Notes belong to that business: if the lead moves to
 * another business, the new one never sees them. Management can read them
 * all. Read and write it only through LeadNotesMapper.
 *
 * - business_id: the business that wrote it;
 * - author: who wrote it (NULL once that user is deleted). Only the author
 *   may edit or delete it;
 * - updated_at: NULL until the author first edits it.
 */
#[ORM\Entity]
#[ORM\Table(name: 'lead_notes')]
#[ORM\HasLifecycleCallbacks]
class LeadNote
{
    use HasIntegerId;
    use HasCreatedAt;
    use HasUpdatedAt;

    public const int MAX_LENGTH = 2000;

    #[ORM\ManyToOne(targetEntity: Enquiry::class)]
    #[ORM\JoinColumn(name: 'enquiry_id', nullable: false, onDelete: 'CASCADE')]
    private Enquiry $enquiry;

    #[ORM\ManyToOne(targetEntity: Business::class)]
    #[ORM\JoinColumn(name: 'business_id', nullable: false, onDelete: 'RESTRICT')]
    private Business $business;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'author', nullable: true, onDelete: 'SET NULL')]
    private ?User $author;

    #[ORM\Column(type: Types::TEXT)]
    private string $body;

    public function __construct(Enquiry $enquiry, Business $business, User $author, string $body)
    {
        $this->enquiry = $enquiry;
        $this->business = $business;
        $this->author = $author;
        $this->body = self::cleanBody($body);
    }

    /**
     * Its author changes the text (updated_at then marks it edited).
     */
    public function edit(string $body): void
    {
        $this->body = self::cleanBody($body);
    }

    public function isWrittenBy(User $user): bool
    {
        return $this->author !== null && $this->author->getId() === $user->getId();
    }

    public function getEnquiry(): Enquiry
    {
        return $this->enquiry;
    }

    public function getBusiness(): Business
    {
        return $this->business;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    private static function cleanBody(string $body): string
    {
        $body = trim($body);

        if ($body === '') {
            throw new InvalidArgumentException('A note needs some text.');
        }

        return $body;
    }
}
