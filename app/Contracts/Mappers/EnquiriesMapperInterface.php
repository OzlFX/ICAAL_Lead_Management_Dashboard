<?php

declare(strict_types=1);

namespace App\Contracts\Mappers;

use App\Entities\Enquiry;
use App\Entities\HomeImprovement;

/**
 * Sole point of entry for reading and writing the "enquiries" table.
 *
 * @extends MapperInterface<Enquiry>
 */
interface EnquiriesMapperInterface extends MapperInterface
{
    /**
     * Every enquiry, newest first.
     *
     * @return list<Enquiry>
     */
    public function findNewestFirst(): array;

    /**
     * Enquiries for one home improvement, newest first.
     *
     * @return list<Enquiry>
     */
    public function findForHomeImprovement(HomeImprovement $homeImprovement): array;

    public function insert(Enquiry $enquiry): Enquiry;
}
