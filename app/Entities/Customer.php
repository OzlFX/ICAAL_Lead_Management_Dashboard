<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasUuid;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "customers" table: the person behind an enquiry (their contact
 * details). Each enquiry points at one customer (enquiries.customer_id), and
 * a customer may have several enquiries: there is one customer per email
 * address, always stored in lower case (normaliseEmail()). Read and write it
 * only through CustomersMapper.
 *
 * address and postcode are nullable: enquiries sent before the form asked
 * for them have none.
 */
#[ORM\Entity]
#[ORM\Table(name: 'customers')]
class Customer
{
    use HasUuid;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $name;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $email;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $phone;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $address;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $postcode;

    public function __construct(string $name, string $email, string $phone, ?string $address, ?string $postcode)
    {
        $this->changeDetails($name, $email, $phone, $address, $postcode);
    }

    /**
     * Management correcting a lead's contact details (Leads page "Edit").
     */
    public function changeDetails(string $name, string $email, string $phone, ?string $address, ?string $postcode): void
    {
        $this->name = trim($name);
        $this->email = self::normaliseEmail($email);
        $this->phone = trim($phone);
        $this->address = self::blankToNull($address);
        $postcode = self::blankToNull($postcode);
        $this->postcode = $postcode === null ? null : mb_strtoupper($postcode);
    }

    /**
     * How every customer email is stored and looked up: trimmed, lower case.
     */
    public static function normaliseEmail(string $email): string
    {
        return mb_strtolower(trim($email));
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

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function getPostcode(): ?string
    {
        return $this->postcode;
    }

    private static function blankToNull(?string $value): ?string
    {
        $value = $value === null ? '' : trim($value);

        return $value === '' ? null : $value;
    }
}
