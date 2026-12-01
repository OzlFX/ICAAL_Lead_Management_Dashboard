<?php

declare(strict_types=1);

namespace App\Data;

/**
 * What the Add business / Edit business popup sends. Built by
 * SaveBusinessRequest. $typeId is a home_improvements id.
 */
final readonly class BusinessDetails
{
    public function __construct(
        public string $name,
        public string $primaryContactName,
        public string $primaryContactEmail,
        public string $phone,
        public string $address,
        public string $postcode,
        public int $typeId,
    ) {
    }
}
