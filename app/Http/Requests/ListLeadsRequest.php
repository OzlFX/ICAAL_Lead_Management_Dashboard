<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\LeadFilters;
use App\Enums\LeadStatusType;
use App\Http\Requests\Concerns\LimitsResults;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The Leads list's query string: ?limit= (the newest few), and the Leads
 * page's filters ?status= (a status slug) and ?source= (e.g. "form/site").
 * Each only narrows the leads the caller's LeadScope allows.
 */
final class ListLeadsRequest extends FormRequest
{
    use LimitsResults;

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
                'nullable',
                'string',
                Rule::in(array_map(static fn (LeadStatusType $s): string => $s->slug(), LeadStatusType::cases())),
            ],
            'source' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['status.in' => 'Choose a status from the list.'];
    }

    public function filters(): LeadFilters
    {
        $slug = $this->validated('status');
        $source = $this->validated('source');

        return new LeadFilters(
            is_string($slug) ? LeadStatusType::fromSlug($slug) : null,
            is_string($source) && trim($source) !== '' ? trim($source) : null,
        );
    }
}
