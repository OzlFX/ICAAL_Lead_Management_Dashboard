<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Data\EnquiryDetails;
use App\Entities\Customer;
use App\Entities\Enquiry;

/**
 * The fields of an enquiry (contact details, home improvement, message),
 * validated the same way on the public Make An Enquiry form and on
 * Management's Add lead / Edit lead popups. Emails come out in lower case.
 */
trait EnquiryRules
{
    /**
     * @return array<string, list<mixed>>
     */
    protected function enquiryRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50', 'regex:/^[0-9+()\-\s]{7,}$/'],
            'address' => ['required', 'string', 'max:2000'],
            'postcode' => ['required', 'string', 'max:20'],
            'homeImprovementId' => ['required', 'integer', 'min:1'],
            'details' => ['nullable', 'string', 'max:' . Enquiry::MAX_DETAILS_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'homeImprovementId' => 'home improvement',
            'phone' => 'phone number',
        ];
    }

    protected function enquiryDetails(string $source = Enquiry::SOURCE_ENQUIRY_FORM): EnquiryDetails
    {
        $details = $this->validated('details');

        return new EnquiryDetails(
            name: $this->string('name')->toString(),
            email: Customer::normaliseEmail($this->string('email')->toString()),
            phone: $this->string('phone')->toString(),
            address: $this->string('address')->toString(),
            postcode: $this->string('postcode')->toString(),
            homeImprovementId: $this->integer('homeImprovementId'),
            details: is_string($details) ? $details : null,
            source: $source,
        );
    }
}
