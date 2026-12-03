<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasCreatedAt;
use App\Entities\Concerns\HasIntegerId;
use App\Enums\LeadStatusType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

/**
 * Maps the "enquiries" table: a request sent from the public enquiry form,
 * shown as a lead. Read and write it only through EnquiriesMapper.
 *
 * - customer_id: who sent it (their contact details live in "customers");
 * - status_id: where the lead stands (lead_statuses);
 * - source: where it came from ("form/site" for the public enquiry form);
 * - business_id: the installer business Management allocated it to (NULL
 *   until allocated). Installer users only see leads allocated to them.
 */
#[ORM\Entity]
#[ORM\Table(name: 'enquiries')]
#[ORM\HasLifecycleCallbacks]
class Enquiry
{
    use HasIntegerId;
    use HasCreatedAt;

    public const int MAX_DETAILS_LENGTH = 2000;

    /** The source of enquiries sent through the public Make An Enquiry form. */
    public const string SOURCE_ENQUIRY_FORM = 'form/site';

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(name: 'customer_id', nullable: false, onDelete: 'RESTRICT')]
    private Customer $customer;

    #[ORM\ManyToOne(targetEntity: HomeImprovement::class)]
    #[ORM\JoinColumn(name: 'home_improvement_id', nullable: false, onDelete: 'RESTRICT')]
    private HomeImprovement $homeImprovement;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $details;

    /**
     * Where the enquiry came from, e.g. "form/site" (SOURCE_ENQUIRY_FORM).
     * The database default only exists so the column could be added to a
     * table with rows; the app always sets it.
     */
    #[ORM\Column(type: Types::TEXT, options: ['default' => self::SOURCE_ENQUIRY_FORM])]
    private string $source;

    #[ORM\ManyToOne(targetEntity: LeadStatus::class)]
    #[ORM\JoinColumn(name: 'status_id', nullable: false, onDelete: 'RESTRICT')]
    private LeadStatus $status;

    #[ORM\ManyToOne(targetEntity: Business::class)]
    #[ORM\JoinColumn(name: 'business_id', nullable: true, onDelete: 'RESTRICT')]
    private ?Business $business = null;

    public function __construct(
        Customer $customer,
        HomeImprovement $homeImprovement,
        LeadStatus $status,
        string $source,
        ?string $details = null,
    ) {
        $this->customer = $customer;
        $this->status = $status;
        $this->changeDetails($homeImprovement, $source, $details);
    }

    /**
     * What the lead is about, where it came from and its message
     * (Management's Leads page "Edit"). Blank details become null.
     */
    public function changeDetails(HomeImprovement $homeImprovement, string $source, ?string $details): void
    {
        $source = trim($source);

        if ($source === '') {
            throw new InvalidArgumentException('An enquiry needs a source.');
        }

        $this->homeImprovement = $homeImprovement;
        $this->source = $source;
        $details = $details === null ? '' : trim($details);
        $this->details = $details === '' ? null : $details;
    }

    /**
     * Moves the lead to another customer (Management changing its email on
     * the Leads page to one that another customer already has).
     */
    public function changeCustomer(Customer $customer): void
    {
        $this->customer = $customer;
    }

    public function getCustomer(): Customer
    {
        return $this->customer;
    }

    public function getHomeImprovement(): HomeImprovement
    {
        return $this->homeImprovement;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getDetails(): ?string
    {
        return $this->details;
    }

    public function getStatus(): LeadStatus
    {
        return $this->status;
    }

    public function statusType(): LeadStatusType
    {
        return LeadStatusType::from($this->status->getId());
    }

    /**
     * The installer business the lead is allocated to, if any.
     */
    public function getBusiness(): ?Business
    {
        return $this->business;
    }

    /**
     * Gives the lead to $business ($status: Allocated), or takes it away
     * when $business is null ($status: Unallocated).
     */
    public function allocate(?Business $business, LeadStatus $status): void
    {
        $this->business = $business;
        $this->status = $status;
    }

    /**
     * Moves the lead on (e.g. In Progress, Won, Lost) without changing who
     * it's allocated to.
     */
    public function changeStatus(LeadStatus $status): void
    {
        $this->status = $status;
    }
}
