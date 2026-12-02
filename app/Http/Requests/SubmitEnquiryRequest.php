<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\EnquiryDetails;
use App\Entities\Enquiry;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The public enquiry form. Whether the home improvement exists is checked by
 * EnquiryService through the mapper (no "exists:" rule).
 */
final class SubmitEnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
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

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid phone number.',
            'homeImprovementId.required' => 'Choose what your enquiry is about.',
        ];
    }

    public function details(): EnquiryDetails
    {
        $details = $this->validated('details');

        return new EnquiryDetails(
            name: $this->string('name')->toString(),
            email: $this->string('email')->toString(),
            phone: $this->string('phone')->toString(),
            address: $this->string('address')->toString(),
            postcode: $this->string('postcode')->toString(),
            homeImprovementId: $this->integer('homeImprovementId'),
            details: is_string($details) ? $details : null,
        );
    }
}
