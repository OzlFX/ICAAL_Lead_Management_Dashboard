<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Mappers\CaughtEmailsMapperInterface;
use App\Entities\CaughtEmail;

/**
 * Read and clear emails held by the local mail catcher.
 */
final readonly class MailInboxService
{
    private const int DEFAULT_LIMIT = 100;

    public function __construct(private CaughtEmailsMapperInterface $caughtEmails)
    {
    }

    /**
     * @return list<CaughtEmail>
     */
    public function latest(?int $limit = null): array
    {
        return $this->caughtEmails->findLatest($limit ?? self::DEFAULT_LIMIT);
    }

    public function getEmail(int $id): CaughtEmail
    {
        return $this->caughtEmails->findOrFail($id);
    }

    public function clear(): int
    {
        return $this->caughtEmails->deleteAll();
    }
}
