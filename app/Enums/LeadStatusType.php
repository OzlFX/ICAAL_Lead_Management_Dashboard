<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Lead statuses, by their id in the "lead_statuses" table. Values MUST match
 * the rows seeded by migrations (checked by MigrationsTest).
 *
 * New enquiries start Unallocated; allocating one to a business makes it
 * Allocated, and taking the allocation away makes it Unallocated again. The
 * business it's allocated to then moves it on: In Progress, Won or Lost.
 * Management may reject it (choicesIn()).
 */
enum LeadStatusType: int
{
    case Unallocated = 1;
    case Allocated = 2;
    case InProgress = 3;
    case Won = 4;
    case Lost = 5;
    case Rejected = 6;

    public function label(): string
    {
        return match ($this) {
            self::Unallocated => 'Unallocated',
            self::Allocated => 'Allocated',
            self::InProgress => 'In Progress',
            self::Won => 'Won',
            self::Lost => 'Lost',
            self::Rejected => 'Rejected',
        };
    }

    public function slug(): string
    {
        return match ($this) {
            self::Unallocated => 'unallocated',
            self::Allocated => 'allocated',
            self::InProgress => 'in-progress',
            self::Won => 'won',
            self::Lost => 'lost',
            self::Rejected => 'rejected',
        };
    }

    /**
     * The statuses someone allowed to update lead statuses (the
     * "update-lead-status" ability) may give a lead in $portal:
     * Management rejects; the installer business moves its leads on.
     *
     * @return list<self>
     */
    public static function choicesIn(PortalType $portal): array
    {
        return match ($portal) {
            PortalType::Management => [self::Rejected],
            PortalType::Installer => [self::InProgress, self::Won, self::Lost],
        };
    }

    public static function fromSlug(string $slug): ?self
    {
        foreach (self::cases() as $status) {
            if ($status->slug() === $slug) {
                return $status;
            }
        }

        return null;
    }
}
