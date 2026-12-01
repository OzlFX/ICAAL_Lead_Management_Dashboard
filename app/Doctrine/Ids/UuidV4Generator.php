<?php

declare(strict_types=1);

namespace App\Doctrine\Ids;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Id\AbstractIdGenerator;

/**
 * Generates random (version 4) UUIDs for entities using the HasUuid trait.
 *
 * Built on PHP's own random_bytes(), so there is no third-party UUID library
 * to wrap, and ids are created by the application rather than the database
 * (the same on every engine). Doctrine calls it when the entity is persisted.
 */
final class UuidV4Generator extends AbstractIdGenerator
{
    public function generateId(EntityManagerInterface $em, ?object $entity): string
    {
        return self::generate();
    }

    /**
     * e.g. "1b4e28ba-2fa1-41d2-883f-0016d3cca427"
     */
    public static function generate(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40); // version 4
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80); // RFC 4122 variant

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
