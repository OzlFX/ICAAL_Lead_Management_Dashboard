<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\EnquiryDetails;
use App\Http\Requests\Concerns\EnquiryRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The public Make An Enquiry form. Its source is always "form/site".
 *
 * It has a honeypot: a "website" field hidden from people (EnquiryPage), so
 * only bots that fill in every field give it a value. Such a submission is
 * not validated (a bot learns nothing from errors) and isTrapped() tells the
 * controller to answer as usual without storing anything.
 */
final class SubmitEnquiryRequest extends FormRequest
{
    use EnquiryRules;

    /** The honeypot field's name. */
    public const string HONEYPOT = 'website';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return $this->isTrapped() ? [] : $this->enquiryRules();
    }

    /**
     * Whether the hidden honeypot field was filled in: sent by a bot.
     */
    public function isTrapped(): bool
    {
        $value = $this->input(self::HONEYPOT);

        return $value !== null && (! is_string($value) || trim($value) !== '');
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
