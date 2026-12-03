<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Entities\Enquiry;
use App\Http\Resources\Concerns\FormatsDates;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An enquiry shown on the Leads page: the customer, what it's about, the
 * message, its status and the business it's allocated to.
 *
 * @property-read Enquiry $resource
 */
final class LeadResource extends JsonResource
{
    use FormatsDates;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $customer = $this->resource->getCustomer();
        $status = $this->resource->statusType();
        $business = $this->resource->getBusiness();

        return [
            'id' => $this->resource->getId(),
            'customer' => [
                'id' => $customer->getId(),
                'name' => $customer->getName(),
                'email' => $customer->getEmail(),
                'phone' => $customer->getPhone(),
                'address' => $customer->getAddress(),
                'postcode' => $customer->getPostcode(),
            ],
            'homeImprovement' => new HomeImprovementResource($this->resource->getHomeImprovement()),
            'details' => $this->resource->getDetails(),
            // Where the enquiry came from, e.g. "form/site".
            'source' => $this->resource->getSource(),
            'status' => ['id' => $status->value, 'slug' => $status->slug(), 'label' => $status->label()],
            'business' => $business === null ? null : ['id' => $business->getId(), 'name' => $business->getName()],
            'createdAt' => $this->formatDate($this->resource->getCreatedAt()),
        ];
    }
}
