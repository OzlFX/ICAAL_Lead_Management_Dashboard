<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasCreatedAt;
use App\Entities\Concerns\HasIntegerId;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "enquiries" table: a request sent from the public enquiry form.
 * Shown as a lead to Management, and to installer businesses whose type is
 * the enquiry's home improvement. Read and write it only through
 * EnquiriesMapper.
 */
#[ORM\Entity]
#[ORM\Table(name: 'enquiries')]
#[ORM\HasLifecycleCallbacks]
class Enquiry
{
    use HasIntegerId;
    use HasCreatedAt;

    public const int MAX_DETAILS_LENGTH = 2000;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $name;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $email;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $phone;

    #[ORM\ManyToOne(targetEntity: HomeImprovement::class)]
    #[ORM\JoinColumn(name: 'home_improvement_id', nullable: false, onDelete: 'RESTRICT')]
    private HomeImprovement $homeImprovement;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $details;

    public function __construct(
        string $name,
        string $email,
        string $phone,
        HomeImprovement $homeImprovement,
        ?string $details = null,
    ) {
        $this->name = trim($name);
        $this->email = mb_strtolower(trim($email));
        $this->phone = trim($phone);
        $this->homeImprovement = $homeImprovement;
        $details = $details === null ? '' : trim($details);
        $this->details = $details === '' ? null : $details;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getHomeImprovement(): HomeImprovement
    {
        return $this->homeImprovement;
    }

    public function getDetails(): ?string
    {
        return $this->details;
    }
}
