<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\EnquiryDetails;
use App\Http\Requests\Concerns\EnquiryRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Management's Add lead / Edit lead popups (Leads page): the enquiry's
 * fields, its source (where it came from, e.g. "phone") and, when adding,
 * an optional business to assign it to straight away.
 */
final class SaveLeadRequest extends FormRequest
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
        return [
            ...$this->enquiryRules(),
            'source' => ['required', 'string', 'max:255'],
            'business_id' => ['nullable', 'string', 'uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid phone number.',
            'homeImprovementId.required' => 'Choose what the lead is about.',
            'source.required' => 'Say where the lead came from.',
        ];
    }

    public function details(): EnquiryDetails
    {
        return $this->enquiryDetails($this->string('source')->trim()->toString());
    }

    public function businessId(): ?string
    {
        $id = $this->validated('business_id');

        return is_string($id) && $id !== '' ? strtolower($id) : null;
    }
}
