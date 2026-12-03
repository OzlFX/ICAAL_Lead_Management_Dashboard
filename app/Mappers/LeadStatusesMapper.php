<?php

declare(strict_types=1);

namespace App\Mappers;

use App\Contracts\Mappers\LeadStatusesMapperInterface;
use App\Entities\LeadStatus;

/**
 * @extends AbstractMapper<LeadStatus>
 */
final class LeadStatusesMapper extends AbstractMapper implements LeadStatusesMapperInterface
{
    protected function entityClass(): string
    {
        return LeadStatus::class;
    }

    public function insert(LeadStatus $status): LeadStatus
    {
        $this->save($status);

        return $status;
    }
}
