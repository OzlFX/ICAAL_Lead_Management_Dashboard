<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\EnquiryDetails;
use App\Http\Requests\Concerns\EnquiryRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The public Make An Enquiry form. Its source is always "form/site".
 */
final class SubmitEnquiryRequest extends FormRequest
{
    use EnquiryRules;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return $this->enquiryRules();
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
        return $this->enquiryDetails();
    }
}
