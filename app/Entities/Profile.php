<?php

declare(strict_types=1);

namespace App\Entities;

use App\Entities\Concerns\HasCreatedAt;
use App\Entities\Concerns\HasUuid;
use App\Enums\PortalType;
use App\Enums\RoleType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Maps the "profiles" table: what the user settings popup shows. One row
 * per user, linked by user_id (a unique foreign key to users.id), so a
 * profile belongs to exactly one user and is deleted with them. Its own id
 * is a generated UUID v4. Read and write it only through ProfilesMapper.
 *
 * - name and phone_number: set by the user (optional);
 * - portal_access, role, business: a copy of the user's (first) portal
 *   permission, kept in sync by ProfileService whenever access changes.
 *   user_permissions stays the source of truth for what a user may open.
 */
#[ORM\Entity]
#[ORM\Table(name: 'profiles')]
#[ORM\HasLifecycleCallbacks]
class Profile
{
    use HasUuid;
    use HasCreatedAt;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $name = null;

    #[ORM\Column(name: 'phone_number', type: Types::STRING, length: 255, nullable: true)]
    private ?string $phoneNumber = null;

    public function __construct(
        #[ORM\OneToOne(targetEntity: User::class)]
        #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private User $user,
        #[ORM\ManyToOne(targetEntity: Portal::class)]
        #[ORM\JoinColumn(name: 'portal_access', nullable: false, onDelete: 'RESTRICT')]
        private Portal $portalAccess,
        #[ORM\ManyToOne(targetEntity: Role::class)]
        #[ORM\JoinColumn(name: 'role', nullable: false, onDelete: 'RESTRICT')]
        private Role $role,
        #[ORM\ManyToOne(targetEntity: Business::class)]
        #[ORM\JoinColumn(name: 'business', nullable: true, onDelete: 'RESTRICT')]
        private ?Business $business = null,
    ) {
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getPhoneNumber(): ?string
    {
        return $this->phoneNumber;
    }

    public function getPortalAccess(): Portal
    {
        return $this->portalAccess;
    }

    public function getRole(): Role
    {
        return $this->role;
    }

    public function getBusiness(): ?Business
    {
        return $this->business;
    }

    public function portalType(): PortalType
    {
        return PortalType::from($this->portalAccess->getId());
    }

    public function roleType(): RoleType
    {
        return RoleType::from($this->role->getId());
    }

    /**
     * Name and phone from the settings popup; blank values clear them.
     */
    public function changeDetails(?string $name, ?string $phoneNumber): void
    {
        $this->name = self::blankToNull($name);
        $this->phoneNumber = self::blankToNull($phoneNumber);
    }

    /**
     * Mirrors the user's portal permission (see ProfileService::syncAccess()).
     */
    public function changeAccess(Portal $portal, Role $role, ?Business $business): void
    {
        $this->portalAccess = $portal;
        $this->role = $role;
        $this->business = $business;
    }

    private static function blankToNull(?string $value): ?string
    {
        $value = $value === null ? '' : trim($value);

        return $value === '' ? null : $value;
    }
}
