<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasCreatedAt;
use App\Entities\Concerns\HasIntegerId;
use App\Enums\LeadStatusType;
use App\Enums\PortalType;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "lead_status_changes" table: one row each time a lead's status is
 * set, oldest first, so its details popup can show its history. Rows are
 * only ever added. Read and write it only through LeadStatusChangesMapper.
 *
 * - status_id: the status the lead was given;
 * - business_id: the business the lead was allocated to at that moment
 *   (NULL while unallocated). Installers only see rows from while the lead
 *   was theirs;
 * - changed_by: who did it (NULL for the public enquiry form, or a user
 *   since deleted);
 * - portal_id: the portal they did it in (NULL for the enquiry form).
 */
#[ORM\Entity]
#[ORM\Table(name: 'lead_status_changes')]
#[ORM\HasLifecycleCallbacks]
class LeadStatusChange
{
    use HasIntegerId;
    use HasCreatedAt;

    #[ORM\ManyToOne(targetEntity: Enquiry::class)]
    #[ORM\JoinColumn(name: 'enquiry_id', nullable: false, onDelete: 'CASCADE')]
    private Enquiry $enquiry;

    #[ORM\ManyToOne(targetEntity: LeadStatus::class)]
    #[ORM\JoinColumn(name: 'status_id', nullable: false, onDelete: 'RESTRICT')]
    private LeadStatus $status;

    #[ORM\ManyToOne(targetEntity: Business::class)]
    #[ORM\JoinColumn(name: 'business_id', nullable: true, onDelete: 'RESTRICT')]
    private ?Business $business;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'changed_by', nullable: true, onDelete: 'SET NULL')]
    private ?User $changedBy;

    #[ORM\ManyToOne(targetEntity: Portal::class)]
    #[ORM\JoinColumn(name: 'portal_id', nullable: true, onDelete: 'RESTRICT')]
    private ?Portal $portal;

    /**
     * Records $enquiry's current status and business, set by $changedBy in
     * $portal (both null for the public enquiry form).
     */
    public function __construct(Enquiry $enquiry, ?User $changedBy = null, ?Portal $portal = null)
    {
        $this->enquiry = $enquiry;
        $this->status = $enquiry->getStatus();
        $this->business = $enquiry->getBusiness();
        $this->changedBy = $changedBy;
        $this->portal = $portal;
    }

    public function getEnquiry(): Enquiry
    {
        return $this->enquiry;
    }

    public function getStatus(): LeadStatus
    {
        return $this->status;
    }

    public function statusType(): LeadStatusType
    {
        return LeadStatusType::from($this->status->getId());
    }

    public function getBusiness(): ?Business
    {
        return $this->business;
    }

    public function getChangedBy(): ?User
    {
        return $this->changedBy;
    }

    public function portalType(): ?PortalType
    {
        return $this->portal === null ? null : PortalType::from($this->portal->getId());
    }
}
