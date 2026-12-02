<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\LeadStatusType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use LogicException;

/**
 * The Update status popup: the status slug to give the lead. Which statuses
 * an installer may choose (In Progress, Won, Lost) is checked by
 * EnquiryService.
 */
final class UpdateLeadStatusRequest extends FormRequest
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
            'status' => [
                'required',
                'string',
                Rule::in(array_map(static fn (LeadStatusType $s): string => $s->slug(), LeadStatusType::cases())),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Choose a status.',
            'status.in' => 'Choose a status from the list.',
        ];
    }

    public function status(): LeadStatusType
    {
        return LeadStatusType::fromSlug((string) $this->validated('status'))
            ?? throw new LogicException('Validated status has no LeadStatusType.');
    }
}
