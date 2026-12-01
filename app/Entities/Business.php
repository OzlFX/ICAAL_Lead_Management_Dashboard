<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasUuid;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "businesses" table: an installer business that users can belong
 * to (through their Installer portal permission). Its type (a home
 * improvement) decides which enquiries it sees as leads. Read and write it
 * only through BusinessesMapper.
 */
#[ORM\Entity]
#[ORM\Table(name: 'businesses')]
class Business
{
    use HasUuid;

    #[ORM\Column(name: 'business_name', type: Types::STRING, length: 255)]
    private string $name;

    #[ORM\Column(name: 'primary_contact_name', type: Types::STRING, length: 255)]
    private string $primaryContactName;

    #[ORM\Column(name: 'primary_contact_email', type: Types::STRING, length: 255)]
    private string $primaryContactEmail;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $phone;

    #[ORM\Column(type: Types::TEXT)]
    private string $address;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $postcode;

    #[ORM\ManyToOne(targetEntity: HomeImprovement::class)]
    #[ORM\JoinColumn(name: 'type', nullable: false, onDelete: 'RESTRICT')]
    private HomeImprovement $type;

    /**
     * Address that replies to lead emails go to. NULL: use the primary
     * contact email. Set by the business's admins on Business settings.
     */
    #[ORM\Column(name: 'lead_email', type: Types::STRING, length: 255, nullable: true)]
    private ?string $leadEmail = null;

    public function __construct(
        string $name,
        string $primaryContactName,
        string $primaryContactEmail,
        string $phone,
        string $address,
        string $postcode,
        HomeImprovement $type,
    ) {
        $this->changeDetails($name, $primaryContactName, $primaryContactEmail, $phone, $address, $postcode);
        $this->changeType($type);
    }

    public function getType(): HomeImprovement
    {
        return $this->type;
    }

    public function changeType(HomeImprovement $type): void
    {
        $this->type = $type;
    }

    /**
     * The address set on Business settings, or null if it uses the default.
     */
    public function getCustomLeadEmail(): ?string
    {
        return $this->leadEmail;
    }

    /**
     * Where replies to this business's lead emails go: the custom address,
     * else the primary contact email.
     */
    public function leadEmail(): string
    {
        return $this->leadEmail ?? $this->primaryContactEmail;
    }

    /**
     * Blank or null goes back to the primary contact email.
     */
    public function changeLeadEmail(?string $email): void
    {
        $email = $email === null ? '' : mb_strtolower(trim($email));
        $this->leadEmail = $email === '' ? null : $email;
    }

    public function changeDetails(
        string $name,
        string $primaryContactName,
        string $primaryContactEmail,
        string $phone,
        string $address,
        string $postcode,
    ): void {
        $this->name = trim($name);
        $this->primaryContactName = trim($primaryContactName);
        $this->primaryContactEmail = mb_strtolower(trim($primaryContactEmail));
        $this->phone = trim($phone);
        $this->address = trim($address);
        $this->postcode = mb_strtoupper(trim($postcode));
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPrimaryContactName(): string
    {
        return $this->primaryContactName;
    }

    public function getPrimaryContactEmail(): string
    {
        return $this->primaryContactEmail;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function getPostcode(): string
    {
        return $this->postcode;
    }

    public function is(?self $other): bool
    {
        return $other !== null && $other->getId() === $this->getId();
    }
}
