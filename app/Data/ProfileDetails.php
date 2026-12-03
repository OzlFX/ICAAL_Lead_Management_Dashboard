<?php

declare(strict_types=1);

namespace App\Data;

/**
 * What the profile popup sends: the user's own details (never their email).
 */
final readonly class ProfileDetails
{
    public function __construct(
        public ?string $name,
        public ?string $phone,
    ) {
    }
}
